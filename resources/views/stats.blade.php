@extends('layouts.base')

@section('title', 'Statistik Belajar')

@push('head')
<style>
    .page-title { margin: 0 0 2px; font-size: 17px; font-weight: 600; letter-spacing: -0.2px; }
    .page-sub { margin: 0 0 16px; font-size: 12px; color: var(--md-sys-color-on-surface-variant); }

    /* Ringkasan besar */
    .hero-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    @media (max-width: 860px) { .hero-grid { grid-template-columns: repeat(2, 1fr); } }
    .hero-card {
        background: var(--md-sys-color-surface-container);
        border: 1px solid var(--md-sys-color-outline-variant);
        border-radius: 12px;
        padding: 13px 15px;
    }
    .hero-value {
        font-size: 25px;
        font-weight: 600;
        line-height: 1.1;
        letter-spacing: -0.5px;
        font-variant-numeric: tabular-nums;
    }
    .hero-note { font-size: 11px; color: var(--md-sys-color-on-surface-variant); margin-top: 3px; }

    /* Panel */
    .panel-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 14px;
    }
    @media (max-width: 900px) { .panel-grid { grid-template-columns: 1fr; } }
    .panel {
        background: var(--md-sys-color-surface-container);
        border: 1px solid var(--md-sys-color-outline-variant);
        border-radius: 12px;
        padding: 15px 17px;
    }
    .panel-head {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 13px;
    }
    .panel-head md-icon { --md-icon-size: 17px; color: var(--md-sys-color-primary); }
    .panel-title {
        margin: 0;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        color: var(--md-sys-color-on-surface-variant);
    }
    .panel-foot {
        font-size: 11px;
        color: var(--md-sys-color-on-surface-variant);
        margin: 13px 0 0;
        padding-top: 10px;
        border-top: 1px solid var(--md-sys-color-outline-variant);
    }

    /* Bar kategori */
    .bar-row { margin-bottom: 11px; }
    .bar-row:last-child { margin-bottom: 0; }
    .bar-label {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 8px;
        font-size: 12px;
        margin-bottom: 4px;
    }
    .bar-name {
        font-family: var(--audit-font-mono);
        font-size: 12px;
        color: var(--md-sys-color-on-surface);
    }
    .bar-stat { font-size: 11px; color: var(--md-sys-color-on-surface-variant); font-variant-numeric: tabular-nums; }
    .bar-track {
        height: 7px;
        background: var(--md-sys-color-surface-container-highest);
        border-radius: 4px;
        position: relative;
        overflow: hidden;
    }
    .bar-fill {
        position: absolute;
        inset-block: 0;
        left: 0;
        background: var(--md-sys-color-primary);
        border-radius: 4px;
        animation: bar-grow .55s cubic-bezier(.2,.8,.2,1) both;
    }
    .bar-fail {
        position: absolute;
        inset-block: 0;
        left: 0;
        background: var(--audit-failed);
        border-radius: 4px;
        animation: bar-grow .7s cubic-bezier(.2,.8,.2,1) both;
    }
    @keyframes bar-grow { from { width: 0 !important; } }

    .rate-good { color: var(--audit-done); font-weight: 600; }
    .rate-warn { color: var(--audit-moderate); font-weight: 600; }
    .rate-bad  { color: var(--audit-failed); font-weight: 600; }

    /* Top failed */
    .fail-item { margin-bottom: 11px; }
    .fail-item:last-child { margin-bottom: 0; }
    .fail-head {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 3px;
    }
    .fail-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 26px;
        padding: 1px 6px;
        border-radius: 6px;
        background: var(--audit-failed-bg);
        color: var(--audit-failed);
        font-size: 11px;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }
    .fail-cat { font-size: 11px; color: var(--md-sys-color-on-surface-variant); }

    /* Komposisi */
    .comp-row {
        display: flex;
        align-items: center;
        gap: 9px;
        margin-bottom: 8px;
        font-size: 12px;
    }
    .comp-row:last-child { margin-bottom: 0; }
    .comp-name {
        font-family: var(--audit-font-mono);
        width: 68px;
        flex: none;
        font-size: 11px;
    }
    .comp-track {
        flex: 1;
        height: 7px;
        background: var(--md-sys-color-surface-container-highest);
        border-radius: 4px;
        overflow: hidden;
    }
    .comp-fill {
        height: 100%;
        border-radius: 4px;
        animation: bar-grow .55s cubic-bezier(.2,.8,.2,1) both;
    }
    .comp-val {
        width: 62px;
        text-align: right;
        flex: none;
        font-size: 11px;
        color: var(--md-sys-color-on-surface-variant);
        font-variant-numeric: tabular-nums;
    }

    /* Donat risk */
    .donut-wrap {
        display: flex;
        align-items: center;
        gap: 18px;
        margin-bottom: 14px;
    }
    .donut {
        width: 96px;
        height: 96px;
        border-radius: 50%;
        flex: none;
        position: relative;
        display: grid;
        place-items: center;
    }
    .donut::after {
        content: '';
        position: absolute;
        inset: 15px;
        border-radius: 50%;
        background: var(--md-sys-color-surface-container);
    }
    .donut-label {
        position: relative;
        z-index: 1;
        text-align: center;
        line-height: 1.15;
    }
    .donut-label strong { font-size: 17px; font-weight: 600; display: block; }
    .donut-label span { font-size: 10px; color: var(--md-sys-color-on-surface-variant); }
    .legend { flex: 1; min-width: 0; }
    .legend-row {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 12px;
        margin-bottom: 5px;
    }
    .legend-dot { width: 9px; height: 9px; border-radius: 3px; flex: none; }
    .legend-val { margin-left: auto; font-variant-numeric: tabular-nums; color: var(--md-sys-color-on-surface-variant); font-size: 11px; }
</style>
@endpush

@section('content')
<div class="max-w-6xl mx-auto px-4 py-5">

    <h1 class="page-title">Statistik Belajar</h1>
    <p class="page-sub">Di mana error paling sering terjadi — bahan refleksi DevOps</p>

    @php
        $total = max(1, $summary['total']);
        $rateClass = $summary['fail_rate'] >= 15 ? 'rate-bad' : ($summary['fail_rate'] >= 8 ? 'rate-warn' : 'rate-good');
        $safeN = $byRisk->get('safe', 0);
        $modN = $byRisk->get('moderate', 0);
        $dangN = $byRisk->get('dangerous', 0);
        $riskTotal = max(1, $safeN + $modN + $dangN);
        $safeDeg = $safeN / $riskTotal * 360;
        $modDeg = $safeDeg + $modN / $riskTotal * 360;
    @endphp

    {{-- Ringkasan --}}
    <div class="hero-grid">
        <div class="hero-card">
            <span class="m3-label">Total Command</span>
            <div class="hero-value">{{ number_format($summary['total']) }}</div>
            <div class="hero-note">tercatat di audit</div>
        </div>
        <div class="hero-card">
            <span class="m3-label">Gagal / Timeout</span>
            <div class="hero-value" style="color:var(--audit-failed)">{{ number_format($summary['failed']) }}</div>
            <div class="hero-note">butuh perbaikan</div>
        </div>
        <div class="hero-card">
            <span class="m3-label">Fail Rate</span>
            <div class="hero-value {{ $rateClass }}">{{ $summary['fail_rate'] }}%</div>
            <div class="hero-note">{{ $summary['fail_rate'] < 10 ? 'terkendali' : 'perlu perhatian' }}</div>
        </div>
        <div class="hero-card">
            <span class="m3-label">Dangerous</span>
            <div class="hero-value" style="color:var(--audit-danger)">{{ number_format($summary['dangerous']) }}</div>
            <div class="hero-note">command berisiko</div>
        </div>
    </div>

    <div class="panel-grid">
        {{-- Volume & fail rate per kategori --}}
        <div class="panel">
            <div class="panel-head">
                <md-icon>bar_chart</md-icon>
                <h2 class="panel-title">Volume &amp; Fail Rate per Kategori</h2>
            </div>

            @foreach($byCategory as $row)
            @php
                $volPct = round($row->total / $maxTotal * 100);
                $failPct = round($row->total / $maxTotal * $row->fail_rate);
                $rc = $row->fail_rate >= 15 ? 'rate-bad' : ($row->fail_rate >= 8 ? 'rate-warn' : 'rate-good');
            @endphp
            <div class="bar-row">
                <div class="bar-label">
                    <span class="bar-name">{{ $row->category ?? '—' }}</span>
                    <span class="bar-stat">
                        {{ number_format($row->total) }} cmd ·
                        <span class="{{ $rc }}">{{ $row->gagal }} gagal ({{ $row->fail_rate }}%)</span>
                    </span>
                </div>
                <div class="bar-track">
                    <div class="bar-fill" style="width: {{ $volPct }}%"></div>
                    @if($row->fail_rate > 0)
                        <div class="bar-fail" style="width: {{ max(1, $failPct) }}%"></div>
                    @endif
                </div>
            </div>
            @endforeach

            <p class="panel-foot">Bar indigo = volume, overlay merah = porsi gagal. Fail rate ≥15% ditandai merah.</p>
        </div>

        {{-- Top command gagal --}}
        <div class="panel">
            <div class="panel-head">
                <md-icon>error_outline</md-icon>
                <h2 class="panel-title">Command Paling Sering Gagal</h2>
            </div>

            @forelse($topFailed as $item)
            <div class="fail-item">
                <div class="fail-head">
                    <span class="fail-count">{{ $item->n }}×</span>
                    <span class="fail-cat">{{ $item->category ?? '—' }}</span>
                </div>
                <pre class="audit-code-block" style="font-size:11px">{{ $item->cmd }}</pre>
            </div>
            @empty
            <p style="font-size:12px;color:var(--md-sys-color-on-surface-variant)">Belum ada command gagal. 🎉</p>
            @endforelse
        </div>

        {{-- Komposisi status --}}
        <div class="panel">
            <div class="panel-head">
                <md-icon>donut_small</md-icon>
                <h2 class="panel-title">Komposisi Status</h2>
            </div>

            @foreach($byStatus as $status => $n)
            @php
                $color = $status === 'done' ? 'var(--audit-done)'
                       : (in_array($status, ['failed', 'timeout']) ? 'var(--audit-failed)' : 'var(--audit-running)');
            @endphp
            <div class="comp-row">
                <span class="comp-name" style="color: {{ $color }}">{{ $status }}</span>
                <div class="comp-track">
                    <div class="comp-fill" style="width: {{ round($n / $total * 100) }}%; background: {{ $color }}"></div>
                </div>
                <span class="comp-val">{{ number_format($n) }} · {{ round($n / $total * 100) }}%</span>
            </div>
            @endforeach
        </div>

        {{-- Komposisi risk + donat --}}
        <div class="panel">
            <div class="panel-head">
                <md-icon>shield</md-icon>
                <h2 class="panel-title">Komposisi Risk</h2>
            </div>

            <div class="donut-wrap">
                <div class="donut" style="background: conic-gradient(
                        var(--audit-safe) 0deg {{ $safeDeg }}deg,
                        var(--audit-moderate) {{ $safeDeg }}deg {{ $modDeg }}deg,
                        var(--audit-danger) {{ $modDeg }}deg 360deg)">
                    <div class="donut-label">
                        <strong>{{ round($safeN / $riskTotal * 100) }}%</strong>
                        <span>aman</span>
                    </div>
                </div>

                <div class="legend">
                    @foreach([['safe', $safeN, 'var(--audit-safe)'], ['moderate', $modN, 'var(--audit-moderate)'], ['dangerous', $dangN, 'var(--audit-danger)']] as [$name, $n, $c])
                    <div class="legend-row">
                        <span class="legend-dot" style="background: {{ $c }}"></span>
                        <span style="font-family:var(--audit-font-mono);font-size:11px">{{ $name }}</span>
                        <span class="legend-val">{{ number_format($n) }}</span>
                    </div>
                    @endforeach
                </div>
            </div>

            <p class="panel-foot">Semakin sedikit dangerous ke depannya = semakin matang kebiasaan command-mu.</p>
        </div>
    </div>
</div>
@endsection
