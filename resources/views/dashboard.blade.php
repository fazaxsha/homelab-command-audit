@extends('layouts.base')

@section('title', 'Sessions')

@push('head')
<style>
    .stat-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-bottom: 20px;
    }
    @media (max-width: 860px) { .stat-grid { grid-template-columns: repeat(2, 1fr); } }

    .stat-card {
        background: var(--md-sys-color-surface-container);
        border: 1px solid var(--md-sys-color-outline-variant);
        border-radius: 12px;
        padding: 13px 15px;
        position: relative;
        overflow: hidden;
    }
    .stat-card md-icon {
        --md-icon-size: 18px;
        color: var(--md-sys-color-on-surface-variant);
    }
    .stat-head {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 6px;
    }
    .stat-value {
        font-size: 25px;
        font-weight: 600;
        line-height: 1.1;
        letter-spacing: -0.5px;
        font-variant-numeric: tabular-nums;
    }
    .stat-note {
        font-size: 11px;
        color: var(--md-sys-color-on-surface-variant);
        margin-top: 3px;
    }
    .stat-card[data-tone="danger"] { border-color: color-mix(in srgb, var(--audit-danger) 45%, transparent); }
    .stat-card[data-tone="danger"] .stat-value { color: var(--audit-danger); }
    .stat-card[data-tone="danger"] md-icon { color: var(--audit-danger); }
    .stat-card[data-tone="warn"] .stat-value { color: var(--audit-moderate); }
    .stat-card[data-tone="warn"] md-icon { color: var(--audit-moderate); }
    .stat-card[data-tone="ok"] .stat-value { color: var(--md-sys-color-primary); }
    .stat-card[data-tone="ok"] md-icon { color: var(--md-sys-color-primary); }

    .session-list {
        background: var(--md-sys-color-surface-container);
        border: 1px solid var(--md-sys-color-outline-variant);
        border-radius: 12px;
        overflow: hidden;
    }
    .session-item {
        --md-list-item-leading-space: 14px;
        --md-list-item-trailing-space: 10px;
    }
    .session-title {
        font-weight: 500;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .session-meta {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 11px;
        color: var(--md-sys-color-on-surface-variant);
        flex-wrap: wrap;
    }
    .cmd-count {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        background: var(--md-sys-color-surface-container-highest);
        border-radius: 6px;
        padding: 1px 7px;
        font-size: 11px;
        font-variant-numeric: tabular-nums;
        font-weight: 500;
    }
    .empty-state {
        background: var(--md-sys-color-surface-container);
        border: 1px solid var(--md-sys-color-outline-variant);
        border-radius: 12px;
        padding: 40px 24px;
        text-align: center;
    }
    .empty-state md-icon { --md-icon-size: 38px; color: var(--md-sys-color-outline); }

    .page-head {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
        flex-wrap: wrap;
    }
    .page-title {
        margin: 0;
        font-size: 17px;
        font-weight: 600;
        letter-spacing: -0.2px;
    }
    .page-sub {
        margin: 2px 0 0;
        font-size: 12px;
        color: var(--md-sys-color-on-surface-variant);
    }
</style>
@endpush

@section('content')
<div class="max-w-6xl mx-auto px-4 py-5">

    <div class="page-head">
        <div>
            <h1 class="page-title">Sessions</h1>
            <p class="page-sub">Riwayat sesi kerja AI agent yang terekam</p>
        </div>
        <a href="{{ route('live') }}">
            <md-outlined-button>
                <md-icon slot="icon">sensors</md-icon>
                Pantau Live
            </md-outlined-button>
        </a>
    </div>

    {{-- Kartu statistik --}}
    @php
        $total = max(1, $stats['total_commands']);
        $dangerPct = round($stats['dangerous'] / $total * 100, 1);
    @endphp
    <div class="stat-grid">
        <div class="stat-card" data-tone="ok">
            <div class="stat-head">
                <md-icon>folder_open</md-icon>
                <span class="m3-label">Sessions</span>
            </div>
            <div class="stat-value">{{ number_format($stats['total_sessions']) }}</div>
            <div class="stat-note">sesi terekam</div>
        </div>

        <div class="stat-card">
            <div class="stat-head">
                <md-icon>code</md-icon>
                <span class="m3-label">Commands</span>
            </div>
            <div class="stat-value">{{ number_format($stats['total_commands']) }}</div>
            <div class="stat-note">total dieksekusi</div>
        </div>

        <div class="stat-card" data-tone="danger">
            <div class="stat-head">
                <md-icon>warning</md-icon>
                <span class="m3-label">Dangerous</span>
            </div>
            <div class="stat-value">{{ number_format($stats['dangerous']) }}</div>
            <div class="stat-note">{{ $dangerPct }}% dari total</div>
            <md-linear-progress value="{{ min(1, $stats['dangerous'] / $total) }}"
                                style="--md-linear-progress-active-indicator-color: var(--audit-danger); margin-top:7px"></md-linear-progress>
        </div>

        <div class="stat-card" data-tone="warn">
            <div class="stat-head">
                <md-icon>hourglass_top</md-icon>
                <span class="m3-label">Stuck</span>
            </div>
            <div class="stat-value">{{ number_format($stats['stuck']) }}</div>
            <div class="stat-note">running &gt; 5 menit</div>
        </div>
    </div>

    {{-- Daftar session --}}
    @if($sessions->isEmpty())
        <div class="empty-state">
            <md-icon>inbox</md-icon>
            <p style="font-weight:500;margin:8px 0 3px">Belum ada session tercatat</p>
            <p style="font-size:12px;color:var(--md-sys-color-on-surface-variant);margin:0">
                Collector ETL mengisi tabel ini otomatis dari <code class="audit-mono">~/.hermes/state.db</code>
            </p>
        </div>
    @else
        <div class="session-list">
            <md-list>
                @foreach($sessions as $s)
                <md-list-item type="link" href="{{ route('sessions.show', $s->id) }}" class="session-item">
                    <md-icon slot="start">{{ $s->status === 'active' ? 'play_circle' : 'history' }}</md-icon>

                    <div slot="headline" class="session-title">{{ $s->displayTitle() }}</div>

                    <div slot="supporting-text">
                        <span class="session-meta">
                            <span>{{ optional($s->started_at)->diffForHumans() }}</span>
                            @if($s->host)<span>·</span><span>{{ $s->host }}</span>@endif
                            <span class="audit-badge" data-v="{{ $s->status === 'active' ? 'running' : 'safe' }}">{{ $s->status }}</span>
                        </span>
                    </div>

                    <div slot="end" style="display:flex;align-items:center;gap:8px">
                        <span class="cmd-count">
                            <md-icon style="--md-icon-size:13px">code</md-icon>{{ number_format($s->command_logs_count) }}
                        </span>
                        <md-icon style="color:var(--md-sys-color-outline)">chevron_right</md-icon>
                    </div>
                </md-list-item>
                @if(!$loop->last)<md-divider></md-divider>@endif
                @endforeach
            </md-list>
        </div>

        <div class="mt-3">{{ $sessions->links() }}</div>
    @endif
</div>
@endsection
