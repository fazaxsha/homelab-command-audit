<?php

namespace App\Http\Controllers;

use App\Models\AuditSession;
use App\Models\CommandLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $sessions = AuditSession::withCount('commandLogs')
            ->orderByDesc('started_at')
            ->paginate(25);

        $stats = [
            'total_sessions' => AuditSession::count(),
            'total_commands' => CommandLog::count(),
            'dangerous' => CommandLog::where('risk_level', 'dangerous')->count(),
            'stuck' => CommandLog::where('status', 'running')
                ->where('started_at', '<', now()->subMinutes(5))->count(),
        ];

        return view('dashboard', compact('sessions', 'stats'));
    }

    /**
     * Command Explorer: cari & filter semua command lintas session.
     */
    public function commands(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $category = (string) $request->query('category', '');
        $risk = (string) $request->query('risk', '');
        $status = (string) $request->query('status', '');
        $sessionId = (string) $request->query('session', '');

        $logs = CommandLog::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('command', 'like', "%{$q}%")
                        ->orWhere('reasoning', 'like', "%{$q}%")
                        ->orWhere('stdout', 'like', "%{$q}%");
                });
            })
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($risk !== '', fn ($query) => $query->where('risk_level', $risk))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($sessionId !== '', fn ($query) => $query->where('session_id', $sessionId))
            ->orderByDesc('started_at')
            ->paginate(50)
            ->withQueryString();

        $categories = CommandLog::whereNotNull('category')
            ->selectRaw('category, count(*) as n')
            ->groupBy('category')
            ->orderByDesc('n')
            ->pluck('n', 'category');

        $sessions = AuditSession::orderByDesc('started_at')->get(['id', 'title']);

        $filters = compact('q', 'category', 'risk', 'status', 'sessionId');

        return view('commands', compact('logs', 'categories', 'sessions', 'filters'));
    }

    /**
     * Statistik belajar: fail rate per kategori, command gagal terbanyak,
     * dan komposisi risk.
     */
    public function stats()
    {
        $byCategory = CommandLog::selectRaw('category, count(*) as total, 
                sum(case when status in ("failed","timeout") then 1 else 0 end) as gagal')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->map(function ($row) {
                $row->fail_rate = $row->total > 0 ? round($row->gagal / $row->total * 100) : 0;
                return $row;
            });

        $maxTotal = max(1, $byCategory->max('total'));

        $topFailed = CommandLog::where('status', '!=', 'done')
            ->selectRaw('substr(command, 1, 80) as cmd, count(*) as n, category')
            ->groupBy('cmd', 'category')
            ->orderByDesc('n')
            ->limit(10)
            ->get();

        $byRisk = CommandLog::selectRaw('risk_level, count(*) as n')
            ->groupBy('risk_level')
            ->pluck('n', 'risk_level');

        $byStatus = CommandLog::selectRaw('status, count(*) as n')
            ->groupBy('status')
            ->pluck('n', 'status');

        $summary = [
            'total' => CommandLog::count(),
            'failed' => CommandLog::whereIn('status', ['failed', 'timeout'])->count(),
            'dangerous' => $byRisk->get('dangerous', 0),
        ];
        $summary['fail_rate'] = $summary['total'] > 0
            ? round($summary['failed'] / $summary['total'] * 100, 1) : 0;

        return view('stats', compact('byCategory', 'maxTotal', 'topFailed', 'byRisk', 'byStatus', 'summary'));
    }

    public function sessionDetail(string $id)
    {
        $session = AuditSession::with('commandLogs')->findOrFail($id);
        return view('session', compact('session'));
    }

    /**
     * Halaman Live: timeline aktivitas Hermes near-realtime.
     */
    public function live()
    {
        return view('live');
    }

    /**
     * Endpoint JSON untuk polling halaman Live.
     * ?after=<id> → hanya event baru setelah id tersebut.
     */
    public function liveFeed(Request $request)
    {
        $after = (int) $request->query('after', 0);

        $events = DB::table('activity_feed')
            ->where('id', '>', $after)
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $lastSync = DB::table('etl_state')->where('key', 'live_watermark')->value('updated_at');
        $running = DB::table('activity_feed')
            ->where('event_type', 'command')
            ->where('status', 'running')
            ->count();

        return response()->json([
            'events' => $events,
            'last_id' => $events->isNotEmpty() ? $events->max('id') : $after,
            'running_commands' => $running,
            'last_sync' => $lastSync,
        ]);
    }
}
