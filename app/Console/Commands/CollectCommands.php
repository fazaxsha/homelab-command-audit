<?php

namespace App\Console\Commands;

use App\Models\AuditSession;
use App\Models\CommandLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CollectCommands extends Command
{
    protected $signature = 'audit:collect {--full : Abaikan watermark, proses semua history}';
    protected $description = 'ETL: baca snapshot state.db Hermes (read-only) → isi audit_sessions & command_logs';

    private array $dangerous = [
        'rm -rf /', 'rm -rf ~', 'rm -rf *', 'mkfs', 'dd if=', ':(){', 'chmod -R 777',
        'iptables -F', 'shutdown', 'reboot', 'halt', 'drop database', 'truncate table',
        'docker system prune', 'docker volume rm', 'git push --force', 'git reset --hard',
        '> /dev/sda',
    ];

    private array $moderate = [
        'sudo ', 'docker rm', 'docker rmi', 'docker stop', 'docker restart', 'docker kill',
        'systemctl stop', 'systemctl restart', 'systemctl disable', 'kill ', 'killall',
        'chown', 'chmod', 'userdel', 'passwd', 'service ', 'iptables', 'ufw ',
        'kubectl delete', 'helm uninstall', 'apt remove', 'apt purge',
    ];

    private array $categories = [
        'docker'      => ['docker ', 'docker-compose', 'compose up', 'compose down'],
        'kubernetes'  => ['kubectl ', 'k3s ', 'helm ', 'k9s'],
        'git'         => ['git ', 'gh '],
        'network'     => ['curl ', 'dig ', 'nslookup', 'ss -', 'netstat', 'iptables', 'ufw ', 'ping ', 'traceroute', 'tailscale', 'ssh ', 'scp '],
        'system'      => ['systemctl', 'apt ', 'apt-get', 'dpkg', 'service ', 'journalctl', 'dmesg', 'uname', 'free ', 'df ', 'du '],
        'database'    => ['sqlite3', 'mysql', 'mariadb', 'psql', 'artisan migrate', 'artisan tinker'],
        'laravel'     => ['artisan', 'composer ', 'php -', 'php '],
        'files'       => ['ls ', 'cat ', 'find ', 'grep ', 'mkdir', 'cp ', 'mv ', 'rm ', 'chmod', 'chown', 'tar ', 'unzip', 'zip '],
        'python'      => ['python', 'pip '],
        'monitoring'  => ['prometheus', 'grafana', 'node_exporter', 'uptime', 'top', 'htop'],
    ];

    // Pola secret yang wajib di-redact SEBELUM masuk Audit DB
    private array $redactions = [
        '/(-p|--password|password|passwd)\s*[=:]\s*\S+/i' => '$1=[REDACTED]',
        // Variabel shell berisi password (TESTPWD='...', MYPWD=..., dll)
        '/\b\w*PWD\w*\s*=\s*(?:\'[^\']*\'|"[^"]*"|\S+)/i' => '[REDACTED_ASSIGN]',
        '/(-P|--pwd)\s+\S+/' => '$1 [REDACTED]',
        '/(token|api[_-]?key|secret|bearer)\s*[=:]\s*[\w.\-]{12,}/i' => '$1=[REDACTED]',
        '/(Authorization:\s*Bearer\s+)\S+/i' => '$1[REDACTED]',
        '/eyJ[\w\-]{10,}\.[\w\-]{10,}\.[\w\-]{10,}/' => '[REDACTED_JWT]',
        '/ghp_[\w]{20,}|glpat-[\w\-]{15,}|sk-[\w]{20,}/' => '[REDACTED_TOKEN]',
        '/xox[baprs]-[\w\-]{10,}/' => '[REDACTED_TOKEN]',
        '/AKIA[\w]{16}/' => '[REDACTED_AWS_KEY]',
        '/-----BEGIN [\w ]*PRIVATE KEY-----/' => '[REDACTED_PRIVATE_KEY]',
    ];

    public function handle(): int
    {
        $t0 = microtime(true);
        $statePath = env('HERMES_STATE_DB', '/data/hermes/state.db.snapshot');

        if (!is_readable($statePath)) {
            $this->error("Snapshot tidak terbaca di {$statePath} — jalankan audit-etl.sh di host dulu");
            $this->recordRun(0, 0, 0, $t0, 'error', "snapshot tidak terbaca: {$statePath}");
            return self::FAILURE;
        }

        try {
            $src = new \SQLite3($statePath, SQLITE3_OPEN_READONLY);
            $src->enableExceptions(true);
        } catch (\Throwable $e) {
            $this->error('Gagal buka snapshot: ' . $e->getMessage());
            $this->recordRun(0, 0, 0, $t0, 'error', $e->getMessage());
            return self::FAILURE;
        }

        $watermark = $this->option('full') ? 0 : (int) $this->getWatermark();

        // ── 1. Assistant messages baru yang punya terminal tool_call ──
        $stmt = $src->prepare("
            SELECT id, session_id, tool_calls, reasoning, reasoning_content, timestamp
            FROM messages
            WHERE role = 'assistant'
              AND tool_calls IS NOT NULL
              AND tool_calls LIKE '%terminal%'
              AND id > :wm
            ORDER BY id
        ");
        $stmt->bindValue(':wm', $watermark, SQLITE3_INTEGER);
        $assistantMsgs = [];
        $res = $stmt->execute();
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $assistantMsgs[] = $row;
        }

        if (empty($assistantMsgs)) {
            // Tetap coba backfill output command yang masih 'running'
            $updated = $this->backfillRunningOutputs($src);
            $this->info('Tidak ada command baru.' . ($updated ? " Backfill output: {$updated}." : ''));
            $this->recordRun(0, 0, $updated, $t0, 'ok', null);
            $src->close();
            return self::SUCCESS;
        }

        // ── 2. Ambil pasangan tool results sekaligus ──
        $callIds = [];
        foreach ($assistantMsgs as $m) {
            foreach ($this->parseToolCalls($m['tool_calls']) as $tc) {
                if ($tc['id']) $callIds[] = $tc['id'];
            }
        }
        $results = $this->fetchToolResults($src, $callIds);

        // ── 3. Metadata session yang terlibat ──
        $sessionsMeta = $this->fetchSessionsMeta($src, array_unique(array_column($assistantMsgs, 'session_id')));

        $newSessions = 0;
        $newCommands = 0;
        $maxMsgId = $watermark;
        $seqCounter = []; // sequence global per session

        foreach ($assistantMsgs as $msg) {
            $sid = $msg['session_id'];
            $reasoning = $this->pickReasoning($msg);

            foreach ($this->parseToolCalls($msg['tool_calls']) as $tc) {
                if ($tc['name'] !== 'terminal' || trim($tc['command']) === '') continue;

                // Idempotent: skip duplikat tool_call_id
                if ($tc['id'] && CommandLog::where('tool_call_id', $tc['id'])->exists()) {
                    $maxMsgId = max($maxMsgId, (int) $msg['id']);
                    continue;
                }

                $auditSession = $this->upsertSession($sid, $sessionsMeta[$sid] ?? []);
                if ($auditSession->wasRecentlyCreated) $newSessions++;

                $seqCounter[$sid] = ($seqCounter[$sid] ?? 0) + 1;

                $log = new CommandLog([
                    'id' => (string) Str::uuid(),
                    'session_id' => $auditSession->id,
                    'sequence' => $seqCounter[$sid],
                    'reasoning' => $reasoning ? Str::limit($this->redact($reasoning), 10000, '') : null,
                    'command' => $this->redact($tc['command']),
                    'risk_level' => $this->assessRisk($tc['command']),
                    'category' => $this->categorize($tc['command']),
                    'started_at' => $msg['timestamp'] ? date('Y-m-d H:i:s', (int) $msg['timestamp']) : null,
                    'tool_call_id' => $tc['id'],
                    'source_msg_id' => $msg['id'],
                    'status' => 'running',
                ]);

                if ($tc['id'] && isset($results[$tc['id']])) {
                    $this->attachOutput($log, $results[$tc['id']]);
                }

                $log->save();
                $newCommands++;
                $maxMsgId = max($maxMsgId, (int) $msg['id']);
            }
        }

        // ── 4. Backfill output untuk command 'running' dari run sebelumnya ──
        $updated = $this->backfillRunningOutputs($src);

        if (!$this->option('full') && $maxMsgId > $watermark) {
            $this->setWatermark($maxMsgId);
        }

        $src->close();
        $this->recordRun($newSessions, $newCommands, $updated, $t0, 'ok', null);
        $this->info(sprintf(
            'ETL selesai: %d session baru, %d command baru, %d output backfill (dari %d pesan assistant).',
            $newSessions, $newCommands, $updated, count($assistantMsgs)
        ));

        return self::SUCCESS;
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    private function parseToolCalls(?string $json): array
    {
        $out = [];
        if (!$json) return $out;
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) return $out;

        foreach ($decoded as $tc) {
            $fn = $tc['function'] ?? null;
            if (!$fn) continue;
            $args = json_decode($fn['arguments'] ?? '{}', true) ?: [];
            $out[] = [
                'id' => $tc['id'] ?? $tc['call_id'] ?? null,
                'name' => $fn['name'] ?? '',
                'command' => $args['command'] ?? '',
            ];
        }
        return $out;
    }

    private function fetchToolResults(\SQLite3 $src, array $callIds): array
    {
        $results = [];
        if (empty($callIds)) return $results;

        $ph = implode(',', array_fill(0, count($callIds), '?'));
        $stmt = $src->prepare("SELECT tool_call_id, content, timestamp FROM messages WHERE role='tool' AND tool_call_id IN ($ph)");
        foreach (array_values($callIds) as $i => $id) {
            $stmt->bindValue($i + 1, $id, SQLITE3_TEXT);
        }
        $res = $stmt->execute();
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $results[$row['tool_call_id']] = $row;
        }
        return $results;
    }

    private function fetchSessionsMeta(\SQLite3 $src, array $sessionIds): array
    {
        $meta = [];
        if (empty($sessionIds)) return $meta;

        $ph = implode(',', array_fill(0, count($sessionIds), '?'));
        $stmt = $src->prepare("SELECT id, title, display_name, started_at, ended_at, cwd FROM sessions WHERE id IN ($ph)");
        foreach (array_values($sessionIds) as $i => $id) {
            $stmt->bindValue($i + 1, $id, SQLITE3_TEXT);
        }
        $res = $stmt->execute();
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $meta[$row['id']] = $row;
        }
        return $meta;
    }

    private function pickReasoning(array $msg): ?string
    {
        foreach (['reasoning_content', 'reasoning', 'reasoning_details'] as $field) {
            if (!empty($msg[$field]) && is_string($msg[$field]) && trim($msg[$field]) !== '') {
                return trim($msg[$field]);
            }
        }
        return null;
    }

    private function upsertSession(string $hermesSessionId, array $meta): AuditSession
    {
        $existing = AuditSession::find($hermesSessionId);
        if ($existing) {
            if (!empty($meta['ended_at']) && $existing->status === 'active') {
                $existing->update([
                    'status' => 'completed',
                    'ended_at' => date('Y-m-d H:i:s', (int) $meta['ended_at']),
                ]);
            }
            return $existing;
        }

        return AuditSession::create([
            'id' => $hermesSessionId,
            'title' => $meta['title'] ?? $meta['display_name'] ?? null,
            'host' => $meta['cwd'] ?? null,
            'started_at' => isset($meta['started_at']) ? date('Y-m-d H:i:s', (int) $meta['started_at']) : null,
            'ended_at' => !empty($meta['ended_at']) ? date('Y-m-d H:i:s', (int) $meta['ended_at']) : null,
            'status' => !empty($meta['ended_at']) ? 'completed' : 'active',
        ]);
    }

    /**
     * Command yang terekam saat masih running (output belum ada di snapshot saat itu)
     * dicoba dipasangkan ulang dengan output yang kini sudah tersedia.
     */
    private function backfillRunningOutputs(\SQLite3 $src): int
    {
        $pending = CommandLog::where('status', 'running')->whereNotNull('tool_call_id')->get();
        if ($pending->isEmpty()) return 0;

        $results = $this->fetchToolResults($src, $pending->pluck('tool_call_id')->all());
        $updated = 0;
        foreach ($pending as $log) {
            if (isset($results[$log->tool_call_id])) {
                $this->attachOutput($log, $results[$log->tool_call_id]);
                $log->save();
                $updated++;
            }
        }
        return $updated;
    }

    private function attachOutput(CommandLog $log, array $resultRow): void
    {
        $content = $resultRow['content'] ?? '';
        $data = json_decode($content, true);

        if (is_array($data) && array_key_exists('output', $data)) {
            $log->stdout = mb_substr($this->redact((string) $data['output']), 0, 50000);
            $log->exit_code = isset($data['exit_code']) ? (int) $data['exit_code'] : null;
            if ($log->exit_code === 0) {
                $log->status = 'done';
            } elseif ($log->exit_code !== null && $log->exit_code < 0) {
                $log->status = 'timeout';
            } else {
                $log->status = 'failed';
            }
        } else {
            $log->stdout = mb_substr($this->redact($content), 0, 50000);
            $log->status = 'done';
        }
        $log->finished_at = !empty($resultRow['timestamp']) ? date('Y-m-d H:i:s', (int) $resultRow['timestamp']) : null;
    }

    private function assessRisk(string $command): string
    {
        $lower = strtolower($command);

        // curl/wget piped ke shell = selalu dangerous
        if (preg_match('/(curl|wget)\s+[^|]*\|\s*(sudo\s+)?(ba)?sh/i', $lower)) {
            return 'dangerous';
        }

        foreach ($this->dangerous as $pattern) {
            if (str_contains($lower, strtolower($pattern))) return 'dangerous';
        }

        foreach ($this->moderate as $pattern) {
            if (str_contains($lower, strtolower($pattern))) return 'moderate';
        }

        return 'safe';
    }

    private function categorize(string $command): string
    {
        $lower = strtolower($command);
        foreach ($this->categories as $cat => $keywords) {
            foreach ($keywords as $kw) {
                if (str_starts_with($lower, $kw) || str_contains($lower, ' ' . $kw) || str_contains($lower, '&& ' . $kw) || str_contains($lower, '| ' . $kw)) {
                    return $cat;
                }
            }
        }
        return 'general';
    }

    private function redact(string $text): string
    {
        foreach ($this->redactions as $pattern => $replacement) {
            $text = preg_replace($pattern, $replacement, $text);
        }
        return $text;
    }

    private function getWatermark(): string
    {
        return DB::table('etl_state')->where('key', 'last_msg_id')->value('value') ?? '0';
    }

    private function setWatermark(int $id): void
    {
        DB::table('etl_state')->updateOrInsert(
            ['key' => 'last_msg_id'],
            ['value' => (string) $id, 'updated_at' => now()]
        );
    }

    private function recordRun(int $newSessions, int $newCommands, int $updated, float $t0, string $status, ?string $message): void
    {
        DB::table('etl_runs')->insert([
            'run_at' => now(),
            'new_sessions' => $newSessions,
            'new_commands' => $newCommands,
            'updated_commands' => $updated,
            'duration_ms' => (int) ((microtime(true) - $t0) * 1000),
            'status' => $status,
            'message' => $message,
        ]);
    }
}
