@extends('layouts.base')

@section('title', $session->displayTitle())

@push('head')
<style>
    .sess-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        padding-bottom: 14px;
        margin-bottom: 18px;
        border-bottom: 1px solid var(--md-sys-color-outline-variant);
        flex-wrap: wrap;
    }
    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 11px;
        color: var(--md-sys-color-on-surface-variant);
        margin-bottom: 5px;
    }
    .back-link:hover { color: var(--md-sys-color-primary); }
    .back-link md-icon { --md-icon-size: 15px; }
    .sess-title { margin: 0; font-size: 17px; font-weight: 600; letter-spacing: -0.2px; }
    .sess-meta {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-top: 4px;
        font-size: 12px;
        color: var(--md-sys-color-on-surface-variant);
        flex-wrap: wrap;
    }

    /* Timeline dengan rail vertikal */
    .timeline { position: relative; padding-left: 30px; }
    .timeline::before {
        content: '';
        position: absolute;
        left: 10px;
        top: 6px;
        bottom: 6px;
        width: 2px;
        background: var(--md-sys-color-outline-variant);
        border-radius: 2px;
    }

    .tl-item { position: relative; margin-bottom: 12px; }
    .tl-item:last-child { margin-bottom: 0; }

    .tl-node {
        position: absolute;
        left: -30px;
        top: 11px;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        background: var(--md-sys-color-surface-container-high);
        border: 2px solid var(--md-sys-color-surface);
        z-index: 1;
    }
    .tl-node md-icon { --md-icon-size: 13px; color: var(--md-sys-color-on-surface-variant); }
    .tl-item[data-status="done"] .tl-node   { background: var(--audit-done-bg); }
    .tl-item[data-status="done"] .tl-node md-icon { color: var(--audit-done); }
    .tl-item[data-status="failed"] .tl-node,
    .tl-item[data-status="timeout"] .tl-node { background: var(--audit-failed-bg); }
    .tl-item[data-status="failed"] .tl-node md-icon,
    .tl-item[data-status="timeout"] .tl-node md-icon { color: var(--audit-failed); }
    .tl-item[data-status="running"] .tl-node { background: var(--audit-running-bg); }
    .tl-item[data-status="running"] .tl-node md-icon { color: var(--audit-running); }

    .tl-card {
        background: var(--md-sys-color-surface-container);
        border: 1px solid var(--md-sys-color-outline-variant);
        border-radius: 10px;
        padding: 11px 13px;
    }
    .tl-card[data-risk="dangerous"] { border-color: color-mix(in srgb, var(--audit-danger) 40%, var(--md-sys-color-outline-variant)); }

    .tl-meta {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 7px;
        flex-wrap: wrap;
        font-size: 11px;
        color: var(--md-sys-color-on-surface-variant);
    }
    .seq-badge {
        font-family: var(--audit-font-mono);
        font-size: 11px;
        color: var(--md-sys-color-outline);
    }

    /* Reasoning sebagai kutipan */
    .tl-reasoning {
        border-left: 2px solid var(--md-sys-color-primary);
        padding: 2px 0 2px 10px;
        margin: 9px 0 0;
        font-size: 12px;
        line-height: 1.6;
        color: var(--md-sys-color-on-surface-variant);
    }
    .tl-reasoning .m3-label {
        display: flex;
        align-items: center;
        gap: 4px;
        margin-bottom: 3px;
        color: var(--md-sys-color-primary);
    }
    .tl-reasoning md-icon { --md-icon-size: 13px; }

    .tl-cmd-wrap { position: relative; }
    .tl-copy {
        position: absolute;
        top: 4px;
        right: 4px;
        opacity: 0;
        transition: opacity .15s;
        --md-icon-button-state-layer-height: 26px;
        --md-icon-button-state-layer-width: 26px;
        --md-icon-button-icon-size: 14px;
    }
    .tl-cmd-wrap:hover .tl-copy { opacity: 1; }

    .tl-note {
        display: flex;
        gap: 6px;
        align-items: flex-start;
        background: var(--audit-moderate-bg);
        color: var(--md-sys-color-on-surface);
        border-radius: 8px;
        padding: 7px 10px;
        margin-top: 9px;
        font-size: 12px;
    }
    .tl-note md-icon { --md-icon-size: 15px; color: var(--audit-moderate); flex: none; }

    .tl-output { margin-top: 9px; }
    .tl-output summary {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        cursor: pointer;
        font-size: 11px;
        color: var(--md-sys-color-on-surface-variant);
        padding: 3px 9px;
        border: 1px solid var(--md-sys-color-outline-variant);
        border-radius: 6px;
        list-style: none;
        user-select: none;
    }
    .tl-output summary::-webkit-details-marker { display: none; }
    .tl-output summary:hover {
        background: var(--md-sys-color-surface-container-highest);
        color: var(--md-sys-color-on-surface);
    }
    .tl-output summary md-icon { --md-icon-size: 14px; }
    .tl-output[open] summary { margin-bottom: 7px; }
    .tl-output pre { max-height: 300px; overflow: auto; }
    .tl-stderr {
        font-family: var(--audit-font-mono);
        font-size: 11px;
        color: var(--audit-failed);
        white-space: pre-wrap;
        word-break: break-word;
        margin: 7px 0 0;
        max-height: 150px;
        overflow: auto;
    }

    .empty-state {
        background: var(--md-sys-color-surface-container);
        border: 1px solid var(--md-sys-color-outline-variant);
        border-radius: 12px;
        padding: 40px 24px;
        text-align: center;
    }
    .empty-state md-icon { --md-icon-size: 38px; color: var(--md-sys-color-outline); }
</style>
@endpush

@section('content')
<div class="max-w-4xl mx-auto px-4 py-5">

    <div class="sess-head">
        <div style="min-width:0">
            <a href="{{ route('dashboard') }}" class="back-link">
                <md-icon>arrow_back</md-icon> Sessions
            </a>
            <h1 class="sess-title">{{ $session->displayTitle() }}</h1>
            <div class="sess-meta">
                <span>{{ $session->host ?? 'host tidak diketahui' }}</span>
                <span>·</span>
                <span>{{ number_format($session->commandLogs->count()) }} command</span>
                <span>·</span>
                <span>mulai {{ optional($session->started_at)->diffForHumans() }}</span>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:8px">
            <span class="audit-badge" data-v="{{ $session->status === 'active' ? 'running' : 'safe' }}">
                @if($session->status === 'active')<md-icon style="--md-icon-size:12px">play_circle</md-icon>@endif
                {{ $session->status }}
            </span>
            <a href="{{ route('commands', ['session' => $session->id]) }}">
                <md-outlined-button>
                    <md-icon slot="icon">filter_alt</md-icon>
                    Filter di Explorer
                </md-outlined-button>
            </a>
        </div>
    </div>

    @if($session->commandLogs->isEmpty())
        <div class="empty-state">
            <md-icon>inbox</md-icon>
            <p style="font-weight:500;margin:8px 0 3px">Belum ada command di session ini</p>
        </div>
    @else
    <div class="timeline">
        @foreach($session->commandLogs as $log)
        <div class="tl-item" data-status="{{ $log->status }}">
            <div class="tl-node">
                <md-icon>
                    @if($log->status === 'done') check
                    @elseif(in_array($log->status, ['failed', 'timeout'])) close
                    @elseif($log->status === 'running') autorenew
                    @else terminal @endif
                </md-icon>
            </div>

            <div class="tl-card" data-risk="{{ $log->risk_level }}">
                <div class="tl-meta">
                    <span class="seq-badge">#{{ $log->sequence }}</span>
                    <span class="audit-badge" data-v="{{ $log->risk_level }}">{{ $log->risk_level }}</span>
                    <span class="audit-badge" data-v="{{ $log->status }}">
                        {{ $log->status }}@if($log->exit_code !== null) · exit {{ $log->exit_code }}@endif
                    </span>
                    @if($log->category)<span>{{ $log->category }}</span>@endif
                    @if($log->started_at)<span style="margin-left:auto">{{ $log->started_at->format('H:i:s') }}</span>@endif
                </div>

                @if($log->reasoning)
                <div class="tl-reasoning">
                    <span class="m3-label"><md-icon>psychology</md-icon> Reasoning</span>
                    {{ $log->reasoning }}
                </div>
                @endif

                <div class="tl-cmd-wrap" style="margin-top:9px">
                    <pre class="audit-code-block">{{ $log->command }}</pre>
                    <md-icon-button class="tl-copy btn-copy" data-cmd="{{ $log->command }}"
                                    title="Copy command" aria-label="Copy command">
                        <md-icon>content_copy</md-icon>
                    </md-icon-button>
                </div>

                @if($log->learning_note)
                <div class="tl-note">
                    <md-icon>lightbulb</md-icon>
                    <span>{{ $log->learning_note }}</span>
                </div>
                @endif

                @if($log->stdout || $log->stderr)
                <details class="tl-output">
                    <summary><md-icon>terminal</md-icon> Output</summary>
                    @if($log->stdout)
                        <pre class="audit-code-block">{{ $log->stdout }}</pre>
                    @endif
                    @if($log->stderr)
                        <pre class="tl-stderr">{{ $log->stderr }}</pre>
                    @endif
                </details>
                @endif
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>

<script type="module">
    document.querySelectorAll('.btn-copy').forEach((btn) => {
        btn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(btn.dataset.cmd || '');
                const icon = btn.querySelector('md-icon');
                const prev = icon.textContent;
                icon.textContent = 'check';
                setTimeout(() => { icon.textContent = prev; }, 1200);
            } catch (e) {}
        });
    });
</script>
@endsection
