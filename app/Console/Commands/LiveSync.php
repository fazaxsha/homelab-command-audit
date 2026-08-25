<?php

namespace App\Console\Commands;

use App\Services\CommandClassifier;
use App\Services\Redactor;
use App\Services\TelegramNotifier;
use App\Services\ToolCallParser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Live sync daemon: poll state.db Hermes (read-only, WAL aktif) setiap beberapa detik
 * dan menulis event baru ke activity_feed untuk halaman /live.
 *
 * Desain aman:
 * - Buka SQLite3 OPEN_READONLY + query_only → tidak mungkin menulis ke state.db
 * - Watermark hermes_msg_id sendiri (live_watermark), terpisah dari ETL batch
 * - Semua teks lewat Redactor sebelum masuk Audit DB
 * - Satu event per pesan terminal (status running → di-update jadi done/failed saat hasil muncul)
 */
class LiveSync extends Command
{
    protected $signature = 'audit:live-sync {--once : Satu putaran saja (untuk testing)}';
    protected $description = 'Daemon live: baca state.db Hermes tiap beberapa detik → activity_feed';

    private int $intervalSec = 3;
    private int $contentLimit = 8000;

    public function handle(): int
    {
        $statePath = env('HERMES_LIVE_DB', '/data/hermes-live/state.db');

        if (!is_readable($statePath)) {
            $this->error("state.db live tidak terbaca di {$statePath} — cek mount read-only di docker-compose");
            return self::FAILURE;
        }

        try {
            $src = new \SQLite3($statePath, SQLITE3_OPEN_READONLY);
            $src->enableExceptions(true);
            $src->exec('PRAGMA query_only = ON');
            // WAL aktif di sumber; pembaca read-only tidak butuh checkpoint
            $src->busyTimeout(2000);
        } catch (\Throwable $e) {
            $this->error('Gagal buka state.db: ' . $e->getMessage());
            return self::FAILURE;
        }

        $this->info('live-sync jalan; interval ' . $this->intervalSec . 's; sumber ' . $statePath);

        do {
            try {
                $this->tick($src);
            } catch (\Throwable $e) {
                $this->error('tick error: ' . $e->getMessage());
            }
            if (!$this->option('once')) {
                sleep($this->intervalSec);
            }
        } while (!$this->option('once'));

        $src->close();
        return self::SUCCESS;
    }

    private function tick(\SQLite3 $src): void
    {
        $wm = $this->getWatermark();

        // ── 1. Pesan baru (user / assistant / tool) sejak watermark ──
        $stmt = $src->prepare("
            SELECT id, session_id, role, content, tool_calls, tool_call_id, timestamp
            FROM messages
            WHERE id > :wm
            ORDER BY id
            LIMIT 500
        ");
        $stmt->bindValue(':wm', $wm, SQLITE3_INTEGER);
        $res = $stmt->execute();

        $rows = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            $rows[] = $row;
        }
        if (empty($rows)) {
            $this->refreshRunningCommands($src);
            return;
        }

        $maxId = $wm;
        foreach ($rows as $row) {
            $this->processMessage($row);
            $maxId = max($maxId, (int) $row['id']);
        }
        $this->setWatermark($maxId);

        // ── 2. Update status command yang masih running ──
        $this->refreshRunningCommands($src);
    }

    private function processMessage(array $row): void
    {
        $sid = $row['session_id'];
        $eventAt = $row['timestamp'] ? date('Y-m-d H:i:s', (int) $row['timestamp']) : null;

        if ($row['role'] === 'user') {
            if (trim((string) $row['content']) === '') return;
            $this->insertOnce((int) $row['id'], 'user', [
                'session_id' => $sid,
                'content' => Redactor::redact(mb_substr((string) $row['content'], 0, $this->contentLimit)),
                'event_at' => $eventAt,
            ]);
            return;
        }

        if ($row['role'] === 'assistant') {
            $toolCalls = ToolCallParser::parse($row['tool_calls']);
            $terminalCalls = array_values(array_filter($toolCalls, fn ($tc) => $tc['name'] === 'terminal' && trim($tc['command']) !== ''));
            $otherCalls = array_values(array_filter($toolCalls, fn ($tc) => $tc['name'] !== 'terminal'));

            // Command terminal → event 'command'
            foreach ($terminalCalls as $tc) {
                $content = Redactor::redact(mb_substr($tc['command'], 0, $this->contentLimit));
                $data = [
                    'session_id' => $sid,
                    'content' => $content,
                    'tool_call_id' => $tc['id'],
                    'risk_level' => CommandClassifier::assessRisk($tc['command']),
                    'category' => CommandClassifier::categorize($tc['command']),
                    'status' => 'running',
                    'event_at' => $eventAt,
                ];
                if ($tc['id']) {
                    // idempotent per tool_call_id
                    DB::table('activity_feed')->updateOrInsert(
                        ['tool_call_id' => $tc['id'], 'event_type' => 'command'],
                        $data + ['hermes_msg_id' => (int) $row['id'], 'updated_at' => now()]
                    );
                } else {
                    $this->insertOnce((int) $row['id'], 'command', $data);
                }

                // Alert Telegram untuk command berbahaya (dedupe via notified_at)
                if ($data['risk_level'] === 'dangerous') {
                    $this->notifyDangerous($tc['id'] ?: null, (int) $row['id']);
                }
            }

            // Tool lain → event 'tool' (ringkas: nama tool saja)
            if (!empty($otherCalls)) {
                $names = array_values(array_unique(array_map(fn ($tc) => $tc['name'], $otherCalls)));
                $this->insertOnce((int) $row['id'], 'tool', [
                    'session_id' => $sid,
                    'content' => implode(', ', $names),
                    'event_at' => $eventAt,
                ]);
            }

            // Balasan teks (tanpa tool call) → event 'assistant'
            if (empty($toolCalls) && trim((string) $row['content']) !== '') {
                $this->insertOnce((int) $row['id'], 'assistant', [
                    'session_id' => $sid,
                    'content' => Redactor::redact(mb_substr((string) $row['content'], 0, $this->contentLimit)),
                    'event_at' => $eventAt,
                ]);
            }
            return;
        }

        // role=tool: hasil command — tidak jadi event sendiri,
        // dipakai refreshRunningCommands untuk update status.
    }

    /**
     * Pasangkan hasil (role=tool) ke event command yang masih running.
     */
    private function refreshRunningCommands(\SQLite3 $src): void
    {
        $pending = DB::table('activity_feed')
            ->where('event_type', 'command')
            ->where('status', 'running')
            ->whereNotNull('tool_call_id')
            ->get();
        if ($pending->isEmpty()) return;

        $callIds = $pending->pluck('tool_call_id')->all();
        $ph = implode(',', array_fill(0, count($callIds), '?'));
        $stmt = $src->prepare("SELECT tool_call_id, content, timestamp FROM messages WHERE role='tool' AND tool_call_id IN ($ph)");
        foreach (array_values($callIds) as $i => $id) {
            $stmt->bindValue($i + 1, $id, SQLITE3_TEXT);
        }
        $res = $stmt->execute();

        $results = [];
        while ($r = $res->fetchArray(SQLITE3_ASSOC)) {
            $results[$r['tool_call_id']] = $r;
        }

        foreach ($pending as $ev) {
            if (!isset($results[$ev->tool_call_id])) continue;
            $data = json_decode($results[$ev->tool_call_id]['content'] ?? '', true);
            $exit = is_array($data) && array_key_exists('exit_code', $data) ? (int) $data['exit_code'] : null;

            DB::table('activity_feed')->where('id', $ev->id)->update([
                'status' => $exit === null ? 'done' : ($exit === 0 ? 'done' : ($exit < 0 ? 'timeout' : 'failed')),
                'exit_code' => $exit,
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Kirim alert Telegram untuk event command dangerous yang belum dinotifikasi.
     */
    private function notifyDangerous(?string $toolCallId, int $hermesMsgId): void
    {
        if (!TelegramNotifier::enabled()) return;

        $query = DB::table('activity_feed')
            ->where('event_type', 'command')
            ->whereNull('notified_at');
        if ($toolCallId) {
            $query->where('tool_call_id', $toolCallId);
        } else {
            $query->where('hermes_msg_id', $hermesMsgId);
        }
        $ev = $query->first();
        if (!$ev) return;

        $sent = TelegramNotifier::dangerousCommand([
            'content'    => $ev->content,
            'category'   => $ev->category,
            'session_id' => $ev->session_id,
            'event_at'   => $ev->event_at,
        ]);
        if ($sent) {
            DB::table('activity_feed')->where('id', $ev->id)->update(['notified_at' => now()]);
        }
    }

    private function insertOnce(int $hermesMsgId, string $type, array $data): void
    {
        $exists = DB::table('activity_feed')
            ->where('hermes_msg_id', $hermesMsgId)
            ->where('event_type', $type)
            ->when(($data['tool_call_id'] ?? null), fn ($q) => $q->where('tool_call_id', $data['tool_call_id']))
            ->exists();
        if ($exists) return;

        DB::table('activity_feed')->insert($data + [
            'hermes_msg_id' => $hermesMsgId,
            'event_type' => $type,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function getWatermark(): int
    {
        return (int) (DB::table('etl_state')->where('key', 'live_watermark')->value('value') ?? 0);
    }

    private function setWatermark(int $id): void
    {
        DB::table('etl_state')->updateOrInsert(
            ['key' => 'live_watermark'],
            ['value' => (string) $id, 'updated_at' => now()]
        );
    }
}
