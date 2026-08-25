<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark light">
    <title>@yield('title', 'Command Audit') — log.fagamby.cyou</title>

    {{-- Tema diterapkan sebelum render agar tidak ada kedipan (FOUC) --}}
    <script>
        (function () {
            try {
                var t = localStorage.getItem('audit-theme') || 'dark';
                document.documentElement.setAttribute('data-theme', t);
            } catch (e) {}
        })();
    </script>

    {{-- Font: Roboto Flex (UI) + JetBrains Mono (command) + Material Symbols (ikon) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,400;8..144,500;8..144,600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=block" rel="stylesheet">

    {{-- Design token M3 (sumber kebenaran warna/density) --}}
    <link rel="stylesheet" href="{{ asset('css/m3.css') }}">

    {{-- Tailwind hanya untuk layout/spacing; komponen ditangani Material Web --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { corePlugins: { preflight: false } };
    </script>

    {{-- Material Web — SATU bundle untuk seluruh app.
         PITFALL: tiap bundle `/+esm` jsDelivr meng-inline salinan internalnya sendiri
         (md-focus-ring, md-ripple). Memuat >1 bundle → error
         "the name md-focus-ring has already been used with this registry"
         dan komponen kedua gagal ter-hydrate. Jadi: satu entry point saja.
         ~70KB gzip, di-cache sekali, dipakai semua halaman. --}}
    <script type="module" src="https://cdn.jsdelivr.net/npm/@material/web@2.5.0/all.js/+esm"></script>

    @stack('head')

    <style>
        /* App bar */
        .app-bar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: var(--md-sys-color-surface-container-low);
            border-bottom: 1px solid var(--md-sys-color-outline-variant);
        }
        .app-bar-brand {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 600;
            font-size: 13px;
            letter-spacing: 0.3px;
            color: var(--md-sys-color-on-surface);
        }
        .app-bar-brand md-icon { color: var(--md-sys-color-primary); }

        /* Nav tab — dibuat manual agar bisa <a> (SSR, tanpa JS routing) */
        .nav-tabs {
            display: flex;
            align-items: stretch;
            gap: 2px;
            overflow-x: auto;
            scrollbar-width: none;
        }
        .nav-tabs::-webkit-scrollbar { display: none; }
        .nav-tab {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 0 14px;
            height: 40px;
            font-size: 12px;
            font-weight: 500;
            color: var(--md-sys-color-on-surface-variant);
            border-radius: 8px 8px 0 0;
            white-space: nowrap;
            transition: color .15s, background .15s;
            -webkit-tap-highlight-color: transparent;
        }
        .nav-tab md-icon { --md-icon-size: 17px; }
        .nav-tab:hover {
            color: var(--md-sys-color-on-surface);
            background: color-mix(in srgb, var(--md-sys-color-on-surface) 6%, transparent);
        }
        .nav-tab[aria-current="page"] { color: var(--md-sys-color-primary); }
        .nav-tab[aria-current="page"]::after {
            content: '';
            position: absolute;
            left: 10px; right: 10px; bottom: 0;
            height: 3px;
            border-radius: 3px 3px 0 0;
            background: var(--md-sys-color-primary);
        }

        .user-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            color: var(--md-sys-color-on-surface-variant);
        }
        .user-chip md-icon { --md-icon-size: 16px; }

        @media (max-width: 640px) {
            .app-bar-brand span { display: none; }
            .user-chip span { display: none; }
        }
    </style>
</head>
<body>
@auth
<header class="app-bar">
    <div class="max-w-6xl mx-auto px-4">
        {{-- Baris 1: brand + aksi --}}
        <div class="flex items-center gap-3" style="height:44px">
            <a href="{{ route('dashboard') }}" class="app-bar-brand">
                <md-icon>terminal</md-icon>
                <span>COMMAND AUDIT</span>
            </a>

            <span class="flex-1"></span>

            <md-icon-button id="theme-toggle" title="Ganti tema" aria-label="Ganti tema terang/gelap">
                <md-icon id="theme-icon">dark_mode</md-icon>
            </md-icon-button>

            <span class="user-chip">
                <md-icon>account_circle</md-icon>
                <span>{{ Auth::user()->name }}</span>
            </span>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <md-icon-button type="submit" title="Logout" aria-label="Logout">
                    <md-icon>logout</md-icon>
                </md-icon-button>
            </form>
        </div>

        {{-- Baris 2: navigasi --}}
        <nav class="nav-tabs" aria-label="Navigasi utama">
            <a href="{{ route('dashboard') }}" class="nav-tab" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                <md-icon>folder_open</md-icon>Sessions
                <md-ripple></md-ripple>
            </a>
            <a href="{{ route('commands') }}" class="nav-tab" @if(request()->routeIs('commands')) aria-current="page" @endif>
                <md-icon>code</md-icon>Commands
                <md-ripple></md-ripple>
            </a>
            <a href="{{ route('stats') }}" class="nav-tab" @if(request()->routeIs('stats')) aria-current="page" @endif>
                <md-icon>insights</md-icon>Statistik
                <md-ripple></md-ripple>
            </a>
            <a href="{{ route('live') }}" class="nav-tab" @if(request()->routeIs('live')) aria-current="page" @endif>
                <span class="audit-dot" data-state="live"></span>Live
                <md-ripple></md-ripple>
            </a>
        </nav>
    </div>
</header>
@endauth

<main>
    @yield('content')
</main>

<script>
    // Toggle tema — tersimpan di localStorage
    (function () {
        var btn = document.getElementById('theme-toggle');
        var icon = document.getElementById('theme-icon');
        if (!btn) return;

        function sync() {
            var t = document.documentElement.getAttribute('data-theme');
            if (icon) icon.textContent = t === 'dark' ? 'light_mode' : 'dark_mode';
        }
        sync();

        btn.addEventListener('click', function () {
            var cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            var next = cur === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            try { localStorage.setItem('audit-theme', next); } catch (e) {}
            sync();
        });
    })();
</script>

@stack('scripts')
</body>
</html>
