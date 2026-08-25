@extends('layouts.base')

@section('title', 'Command Explorer')

@push('head')
<style>
    .filter-panel {
        background: var(--md-sys-color-surface-container);
        border: 1px solid var(--md-sys-color-outline-variant);
        border-radius: 12px;
        padding: 13px 15px;
        margin-bottom: 16px;
    }
    .filter-row {
        display: flex;
        align-items: center;
        gap: 9px;
        margin-bottom: 10px;
    }
    .filter-row:last-child { margin-bottom: 0; }
    .filter-label {
        font-size: 11px;
        font-weight: 500;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        color: var(--md-sys-color-on-surface-variant);
        width: 62px;
        flex: none;
    }
    .search-field { flex: 1; min-width: 0; }

    md-chip-set { --md-chip-set-space: 5px; }
    md-filter-chip[data-tone="dangerous"][selected] {
        --md-filter-chip-selected-container-color: var(--audit-danger-bg);
        --md-filter-chip-selected-label-text-color: var(--audit-danger);
    }
    md-filter-chip[data-tone="failed"][selected] {
        --md-filter-chip-selected-container-color: var(--audit-failed-bg);
        --md-filter-chip-selected-label-text-color: var(--audit-failed);
    }
    md-filter-chip[data-tone="done"][selected] {
        --md-filter-chip-selected-container-color: var(--audit-done-bg);
        --md-filter-chip-selected-label-text-color: var(--audit-done);
    }
    md-filter-chip[data-tone="moderate"][selected] {
        --md-filter-chip-selected-container-color: var(--audit-moderate-bg);
        --md-filter-chip-selected-label-text-color: var(--audit-moderate);
    }

    .result-bar {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 11px;
        flex-wrap: wrap;
    }
    .result-count {
        font-size: 12px;
        color: var(--md-sys-color-on-surface-variant);
    }
    .result-count strong {
        color: var(--md-sys-color-on-surface);
        font-variant-numeric: tabular-nums;
    }

    /* Kartu command */
    .cmd-card {
        background: var(--md-sys-color-surface-container);
        border: 1px solid var(--md-sys-color-outline-variant);
        border-left: 3px solid var(--md-sys-color-outline-variant);
        border-radius: 10px;
        padding: 10px 13px;
        margin-bottom: 7px;
        transition: border-color .15s, background .15s;
    }
    .cmd-card:hover { background: var(--md-sys-color-surface-container-high); }
    .cmd-card[data-risk="dangerous"] { border-left-color: var(--audit-danger); }
    .cmd-card[data-risk="moderate"]  { border-left-color: var(--audit-moderate); }
    .cmd-card[data-risk="safe"]      { border-left-color: var(--audit-safe); }

    .cmd-meta {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 6px;
        flex-wrap: wrap;
        font-size: 11px;
        color: var(--md-sys-color-on-surface-variant);
    }
    .cmd-reasoning {
        font-size: 12px;
        color: var(--md-sys-color-on-surface-variant);
        margin: 6px 0 0;
        line-height: 1.55;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .cmd-actions {
        display: flex;
        align-items: center;
        gap: 4px;
        margin-top: 7px;
        flex-wrap: wrap;
    }
    .mini-btn {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 11px;
        padding: 3px 9px;
        border-radius: 6px;
        border: 1px solid var(--md-sys-color-outline-variant);
        color: var(--md-sys-color-on-surface-variant);
        background: transparent;
        cursor: pointer;
        font-family: inherit;
        transition: background .15s, color .15s;
    }
    .mini-btn:hover {
        background: var(--md-sys-color-surface-container-highest);
        color: var(--md-sys-color-on-surface);
    }
    .mini-btn md-icon { --md-icon-size: 14px; }

    .empty-state {
        background: var(--md-sys-color-surface-container);
        border: 1px solid var(--md-sys-color-outline-variant);
        border-radius: 12px;
        padding: 40px 24px;
        text-align: center;
    }
    .empty-state md-icon { --md-icon-size: 38px; color: var(--md-sys-color-outline); }

    /* Dialog output */
    md-dialog { max-width: min(900px, 94vw); }
    #out-dialog-cmd {
        font-family: var(--audit-font-mono);
        font-size: 12px;
        background: var(--md-sys-color-surface-container-lowest);
        border: 1px solid var(--md-sys-color-outline-variant);
        border-radius: 8px;
        padding: 8px 10px;
        white-space: pre-wrap;
        word-break: break-word;
        margin: 0 0 12px;
        max-height: 130px;
        overflow: auto;
    }
    #out-dialog-body {
        font-family: var(--audit-font-mono);
        font-size: 12px;
        line-height: 1.6;
        white-space: pre-wrap;
        word-break: break-word;
        margin: 0;
        max-height: 52vh;
        overflow: auto;
    }
    #out-dialog-err {
        font-family: var(--audit-font-mono);
        font-size: 12px;
        color: var(--audit-failed);
        white-space: pre-wrap;
        word-break: break-word;
        margin: 10px 0 0;
        padding-top: 10px;
        border-top: 1px solid var(--md-sys-color-outline-variant);
        max-height: 22vh;
        overflow: auto;
    }
    .page-title { margin: 0 0 2px; font-size: 17px; font-weight: 600; letter-spacing: -0.2px; }
    .page-sub { margin: 0 0 14px; font-size: 12px; color: var(--md-sys-color-on-surface-variant); }

    @media (max-width: 700px) {
        .filter-row { flex-wrap: wrap; }
        .filter-label { width: auto; }
    }
</style>
@endpush

@section('content')
<div class="max-w-6xl mx-auto px-4 py-5">

    <h1 class="page-title">Command Explorer</h1>
    <p class="page-sub">Cari dan filter seluruh command yang pernah dieksekusi agent</p>

    {{-- Form filter: chip = 1 klik langsung submit --}}
    <form method="GET" action="{{ route('commands') }}" id="filter-form" class="filter-panel">

        <div class="filter-row">
            <md-outlined-text-field
                class="search-field"
                name="q"
                label="Cari command, reasoning, atau output"
                value="{{ $filters['q'] }}"
                type="search">
                <md-icon slot="leading-icon">search</md-icon>
            </md-outlined-text-field>

            <md-filled-button type="button" id="btn-search">
                <md-icon slot="icon">search</md-icon>
                Cari
            </md-filled-button>
        </div>

        {{-- Chip kategori: sekali klik = filter aktif --}}
        <div class="filter-row">
            <span class="filter-label">Kategori</span>
            <md-chip-set>
                @foreach($categories as $cat => $n)
                    <md-filter-chip
                        label="{{ $cat }} · {{ $n }}"
                        data-param="category"
                        data-value="{{ $cat }}"
                        @if($filters['category'] === $cat) selected @endif></md-filter-chip>
                @endforeach
            </md-chip-set>
        </div>

        <div class="filter-row">
            <span class="filter-label">Risk</span>
            <md-chip-set>
                @foreach(['safe', 'moderate', 'dangerous'] as $r)
                    <md-filter-chip
                        label="{{ $r }}"
                        data-param="risk"
                        data-value="{{ $r }}"
                        data-tone="{{ $r }}"
                        @if($filters['risk'] === $r) selected @endif></md-filter-chip>
                @endforeach
            </md-chip-set>
        </div>

        <div class="filter-row">
            <span class="filter-label">Status</span>
            <md-chip-set>
                @foreach(['done', 'failed', 'timeout', 'running'] as $st)
                    <md-filter-chip
                        label="{{ $st }}"
                        data-param="status"
                        data-value="{{ $st }}"
                        data-tone="{{ $st }}"
                        @if($filters['status'] === $st) selected @endif></md-filter-chip>
                @endforeach
            </md-chip-set>
        </div>

        <div class="filter-row">
            <span class="filter-label">Session</span>
            <md-outlined-select name="session" id="sel-session" label="Semua session" style="min-width:260px">
                <md-select-option value="" @if($filters['sessionId'] === '') selected @endif>
                    <div slot="headline">Semua session</div>
                </md-select-option>
                @foreach($sessions as $s)
                    <md-select-option value="{{ $s->id }}" @if($filters['sessionId'] === $s->id) selected @endif>
                        <div slot="headline">{{ Str::limit($s->title ?? $s->id, 38) }}</div>
                    </md-select-option>
                @endforeach
            </md-outlined-select>

            @if($filters['q'] || $filters['category'] || $filters['risk'] || $filters['status'] || $filters['sessionId'])
                <a href="{{ route('commands') }}">
                    <md-text-button type="button">
                        <md-icon slot="icon">close</md-icon>
                        Reset
                    </md-text-button>
                </a>
            @endif
        </div>

        {{-- Nilai filter aktif dikirim sebagai hidden agar URL tetap kompatibel --}}
        <input type="hidden" name="category" id="in-category" value="{{ $filters['category'] }}">
        <input type="hidden" name="risk"     id="in-risk"     value="{{ $filters['risk'] }}">
        <input type="hidden" name="status"   id="in-status"   value="{{ $filters['status'] }}">
    </form>

    <div class="result-bar">
        <span class="result-count"><strong>{{ number_format($logs->total()) }}</strong> command ditemukan</span>
    </div>

    {{-- Hasil --}}
    @forelse($logs as $log)
    <div class="cmd-card" data-risk="{{ $log->risk_level }}">
        <div class="cmd-meta">
            <span class="audit-badge" data-v="{{ $log->risk_level }}">
                @if($log->risk_level === 'dangerous')<md-icon style="--md-icon-size:12px">warning</md-icon>@endif
                {{ $log->risk_level }}
            </span>
            <span class="audit-badge" data-v="{{ $log->status }}">
                {{ $log->status }}@if($log->exit_code !== null) · exit {{ $log->exit_code }}@endif
            </span>
            @if($log->category)<span>{{ $log->category }}</span>@endif
            @if($log->started_at)<span>· {{ $log->started_at->format('d M H:i') }}</span>@endif
        </div>

        <pre class="audit-mono">{{ $log->command }}</pre>

        @if($log->reasoning)
            <p class="cmd-reasoning">{{ Str::limit($log->reasoning, 250) }}</p>
        @endif

        <div class="cmd-actions">
            @if($log->stdout || $log->stderr)
                <button type="button" class="mini-btn btn-output"
                        data-cmd="{{ $log->command }}"
                        data-stdout="{{ $log->stdout }}"
                        data-stderr="{{ $log->stderr }}"
                        data-status="{{ $log->status }}">
                    <md-icon>terminal</md-icon>Lihat output
                </button>
            @endif
            <button type="button" class="mini-btn btn-copy" data-cmd="{{ $log->command }}">
                <md-icon>content_copy</md-icon>Copy
            </button>
            <a href="{{ route('sessions.show', $log->session_id) }}" class="mini-btn">
                <md-icon>open_in_new</md-icon>Ke session
            </a>
        </div>
    </div>
    @empty
    <div class="empty-state">
        <md-icon>search_off</md-icon>
        <p style="font-weight:500;margin:8px 0 3px">Tidak ada command yang cocok</p>
        <p style="font-size:12px;color:var(--md-sys-color-on-surface-variant);margin:0">Coba longgarkan filter atau reset pencarian</p>
    </div>
    @endforelse

    <div class="mt-3">{{ $logs->links() }}</div>
</div>

{{-- Dialog output: lebar penuh, jauh lebih enak dibaca daripada collapsible --}}
<md-dialog id="out-dialog">
    <div slot="headline" style="display:flex;align-items:center;gap:8px;font-size:15px">
        <md-icon>terminal</md-icon>
        <span>Output command</span>
        <span class="audit-badge" id="out-dialog-status" style="margin-left:auto"></span>
    </div>
    <form slot="content" method="dialog">
        <pre id="out-dialog-cmd"></pre>
        <pre id="out-dialog-body"></pre>
        <pre id="out-dialog-err" hidden></pre>
    </form>
    <div slot="actions">
        <md-text-button id="out-dialog-copy">
            <md-icon slot="icon">content_copy</md-icon>Copy output
        </md-text-button>
        <md-text-button form="out-dialog-form" id="out-dialog-close">Tutup</md-text-button>
    </div>
</md-dialog>

<script type="module">
    const form = document.getElementById('filter-form');

    // Chip → set hidden input → submit. Klik chip aktif = matikan filter.
    document.querySelectorAll('md-filter-chip[data-param]').forEach((chip) => {
        chip.addEventListener('click', () => {
            const input = document.getElementById('in-' + chip.dataset.param);
            if (!input) return;
            // chip.selected sudah ter-toggle oleh komponen saat event ini jalan
            input.value = chip.selected ? chip.dataset.value : '';
            // Satu filter aktif per grup: matikan chip lain di grup yang sama
            if (chip.selected) {
                document.querySelectorAll(`md-filter-chip[data-param="${chip.dataset.param}"]`).forEach((o) => {
                    if (o !== chip) o.selected = false;
                });
            }
            form.submit();
        });
    });

    document.getElementById('sel-session')?.addEventListener('change', () => form.submit());
    document.getElementById('btn-search')?.addEventListener('click', () => form.submit());
    form.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') { e.preventDefault(); form.submit(); }
    });

    // Dialog output
    const dlg = document.getElementById('out-dialog');
    const dCmd = document.getElementById('out-dialog-cmd');
    const dBody = document.getElementById('out-dialog-body');
    const dErr = document.getElementById('out-dialog-err');
    const dStatus = document.getElementById('out-dialog-status');

    document.querySelectorAll('.btn-output').forEach((btn) => {
        btn.addEventListener('click', () => {
            dCmd.textContent = btn.dataset.cmd || '';
            dBody.textContent = btn.dataset.stdout || '(tidak ada stdout)';
            const err = btn.dataset.stderr || '';
            dErr.hidden = !err;
            dErr.textContent = err;
            dStatus.textContent = btn.dataset.status || '';
            dStatus.setAttribute('data-v', btn.dataset.status || 'safe');
            dlg.show();
        });
    });

    document.getElementById('out-dialog-close')?.addEventListener('click', () => dlg.close());
    document.getElementById('out-dialog-copy')?.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(dBody.textContent); } catch (e) {}
    });

    // Copy command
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
