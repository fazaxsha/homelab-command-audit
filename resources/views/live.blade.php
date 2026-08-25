@extends('layouts.base')

@section('title', 'Live')

@push('head')
<style>
    .live-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        margin-bottom: 14px;
        flex-wrap: wrap;
    }
    .live-title {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        font-size: 17px;
        font-weight: 600;
        letter-spacing: -0.2px;
    }
    .live-sub { margin: 3px 0 0; font-size: 12px; color: var(--md-sys-color-on-surface-variant); }
    .live-status {
        text-align: right;
        font-size: 11px;
        color: var(--md-sys-color-on-surface-variant);
        line-height: 1.5;
    }
    .live-status strong { color: var(--audit-running); font-weight: 500; }

    .live-toolbar {
        display: flex;
        align-items: center;
        gap: 12px;
        background: var(--md-sys-color-surface-container);
        border: 1px solid var(--md-sys-color-outline-variant);
        border-radius: 12px;
        padding: 9px 13px;
        margin-bottom: 4px;
        flex-wrap: wrap;
    }
    .toolbar-switch {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-left: auto;
        font-size: 12px;
        color: var(--md-sys-color-on-surface-variant);
        cursor: pointer;
        user-select: none;
    }

    md-filter-chip[data-tone="user"][selected] {
        --md-filter-chip-selected-container-color: var(--audit-running-bg);
        --md-filter-chip-selected-label-text-color: var(--audit-user);
    }
    md-filter-chip[data-tone="command"][selected] {
        --md-filter-chip-selected-container-color: var(--audit-done-bg);
        --md-filter-chip-selected-label-text-color: var(--audit-cmd);
    }

    #progress-holder { height: 3px; margin-bottom: 12px; }
    #live-progress { width: 100%; opacity: 0; transition: opacity .2s; }
    #live-progress[data-active="1"] { opacity: 1; }

    /* Kartu event */
    .ev {
        background: var(--md-sys-color-surface-container);
        border: 1px solid var(--md-sys-color-outline-variant);
        border-left: 3px solid var(--md-sys-color-outline-variant);
        border-radius: 10px;
        padding: 9px 12px;
        margin-bottom: 7px;
        animation: ev-in .28s cubic-bezier(.2,.8,.2,1) both;
    }
    @keyframes ev-in {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: none; }
    }
    .ev[data-type="user"]      { border-left-color: var(--audit-user); }
    .ev[data-type="assistant"] { border-left-color: var(--audit-agent); }
    .ev[data-type="command"]   { border-left-color: var(--audit-cmd); }
    .ev[data-type="tool"]      { border-left-color: var(--audit-tool); }

    .ev-head {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-bottom: 5px;
        font-size: 11px;
        color: var(--md-sys-color-on-surface-variant);
        flex-wrap: wrap;
    }
    .ev-type {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 10px;
        font-weight: 600;
        letter-spacing: 0.5px;
    }
    .ev-type md-icon { --md-icon-size: 13px; }
    .ev[data-type="user"] .ev-type      { color: var(--audit-user); }
    .ev[data-type="assistant"] .ev-type { color: var(--audit-agent); }
    .ev[data-type="command"] .ev-type   { color: var(--audit-cmd); }
    .ev[data-type="tool"] .ev-type      { color: var(--audit-tool); }

    .ev-body {
        font-family: var(--audit-font-mono);
        font-size: 12px;
        line-height: 1.6;
        white-space: pre-wrap;
        word-break: break-word;
        margin: 0;
        max-height: 260px;
        overflow: auto;
    }
    .ev[data-type="assistant"] .ev-body,
    .ev[data-type="user"] .ev-body {
        font-family: var(--md-ref-typeface-plain);
        font-size: 13px;
    }

    .empty-live {
        background: var(--md-sys-color-surface-container);
        border: 1px dashed var(--md-sys-color-outline-variant);
        border-radius: 12px;
        padding: 44px 24px;
        text-align: center;
    }
    .empty-live md-icon { --md-icon-size: 38px; color: var(--md-sys-color-outline); }
</style>
@endpush

@section('content')
<div class="max-w-4xl mx-auto px-4 py-5">

    <div class="live-head">
        <div>
            <h1 class="live-title">
                <span class="audit-dot" id="live-dot" data-state="idle"></span>
                Live Activity
            </h1>
            <p class="live-sub">Input &amp; aktivitas agent Hermes, near-realtime (poll 3 detik)</p>
        </div>
        <div class="live-status">
            <div id="sync-info">menunggu data…</div>
            <div id="running-info"></div>
        </div>
    </div>

    <div class="live-toolbar">
        <md-chip-set>
            <md-filter-chip label="Semua" data-filter="all" selected></md-filter-chip>
            <md-filter-chip label="User" data-filter="user" data-tone="user"></md-filter-chip>
            <md-filter-chip label="Agent" data-filter="assistant"></md-filter-chip>
            <md-filter-chip label="Command" data-filter="command" data-tone="command"></md-filter-chip>
            <md-filter-chip label="Tool" data-filter="tool"></md-filter-chip>
        </md-chip-set>

        <label class="toolbar-switch">
            <md-switch id="autoscroll" selected touch-target="wrapper"></md-switch>
            auto-scroll
        </label>
    </div>

    <div id="progress-holder">
        <md-linear-progress id="live-progress" indeterminate></md-linear-progress>
    </div>

    <div id="feed"></div>

    <div id="empty" class="empty-live" hidden>
        <md-icon>sensors_off</md-icon>
        <p style="font-weight:500;margin:8px 0 3px">Belum ada aktivitas</p>
        <p style="font-size:12px;color:var(--md-sys-color-on-surface-variant);margin:0">
            Daemon <code class="audit-mono">audit-live-sync</code> akan mengisi feed ini otomatis
        </p>
    </div>
</div>

<script type="module">
(function () {
    let lastId = 0;
    let currentFilter = 'all';
    const feed = document.getElementById('feed');
    const dot = document.getElementById('live-dot');
    const syncInfo = document.getElementById('sync-info');
    const runningInfo = document.getElementById('running-info');
    const emptyBox = document.getElementById('empty');
    const progress = document.getElementById('live-progress');
    const POLL_MS = 3000;

    const typeMeta = {
        user:      { label: 'USER',  icon: 'person' },
        assistant: { label: 'AGENT', icon: 'smart_toy' },
        command:   { label: 'CMD',   icon: 'terminal' },
        tool:      { label: 'TOOL',  icon: 'build' },
    };

    function esc(s) {
        const d = document.createElement('div');
        d.textContent = s ?? '';
        return d.innerHTML;
    }

    function renderEvent(ev) {
        const meta = typeMeta[ev.event_type] || typeMeta.tool;
        const wrap = document.createElement('div');
        wrap.className = 'ev';
        wrap.dataset.type = ev.event_type;
        wrap.dataset.id = ev.id;

        let head = '<div class="ev-head">'
            + '<span class="ev-type"><md-icon>' + meta.icon + '</md-icon>' + meta.label + '</span>'
            + '<span>' + esc(ev.event_at || '') + '</span>';

        if (ev.event_type === 'command') {
            if (ev.risk_level) {
                head += '<span class="audit-badge" data-v="' + esc(ev.risk_level) + '">' + esc(ev.risk_level) + '</span>';
            }
            if (ev.category) head += '<span>' + esc(ev.category) + '</span>';
            if (ev.status) {
                head += '<span class="audit-badge" data-v="' + esc(ev.status) + '" style="margin-left:auto">'
                    + esc(ev.status) + (ev.exit_code !== null && ev.exit_code !== undefined ? ' · exit ' + esc(String(ev.exit_code)) : '')
                    + '</span>';
            }
        }
        head += '</div>';

        wrap.innerHTML = head + '<pre class="ev-body">' + esc(ev.content) + '</pre>';
        return wrap;
    }

    function applyFilter() {
        document.querySelectorAll('.ev').forEach((el) => {
            el.style.display = (currentFilter === 'all' || el.dataset.type === currentFilter) ? '' : 'none';
        });
    }

    async function poll() {
        progress.setAttribute('data-active', '1');
        try {
            const res = await fetch('/live/feed?after=' + lastId, { headers: { 'Accept': 'application/json' } });
            if (res.status === 401 || res.status === 419 || res.redirected) {
                window.location.href = '/login';
                return;
            }
            const data = await res.json();

            if (data.events.length) {
                const autoscroll = document.getElementById('autoscroll')?.selected;
                data.events.slice().reverse().forEach((ev) => feed.appendChild(renderEvent(ev)));
                while (feed.children.length > 400) feed.removeChild(feed.firstChild);
                applyFilter();
                if (autoscroll) window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' });
                lastId = data.last_id;
                dot.setAttribute('data-state', 'live');
            } else {
                dot.setAttribute('data-state', 'live');
            }

            emptyBox.hidden = feed.children.length > 0;
            syncInfo.textContent = 'sinkron ' + new Date().toLocaleTimeString('id-ID');
            runningInfo.innerHTML = data.running_commands > 0
                ? '<strong>' + data.running_commands + ' command berjalan</strong>'
                : '';
        } catch (e) {
            dot.setAttribute('data-state', 'error');
            syncInfo.textContent = 'koneksi terputus, mencoba lagi…';
        } finally {
            progress.setAttribute('data-active', '0');
        }
        setTimeout(poll, POLL_MS);
    }

    // Filter chip: satu aktif sekaligus (perilaku radio)
    document.querySelectorAll('md-filter-chip[data-filter]').forEach((chip) => {
        chip.addEventListener('click', () => {
            const all = document.querySelectorAll('md-filter-chip[data-filter]');
            if (!chip.selected) {
                // klik chip aktif → kembali ke "Semua"
                all.forEach((c) => { c.selected = c.dataset.filter === 'all'; });
                currentFilter = 'all';
            } else {
                all.forEach((c) => { if (c !== chip) c.selected = false; });
                currentFilter = chip.dataset.filter;
            }
            applyFilter();
        });
    });

    poll();
})();
</script>
@endsection
