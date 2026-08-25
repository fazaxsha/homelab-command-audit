@extends('layouts.base')

@section('title', 'Login')

@push('head')
<style>
    .login-wrap {
        min-height: 100vh;
        display: grid;
        place-items: center;
        padding: 24px 16px;
    }
    .login-card {
        width: 100%;
        max-width: 380px;
        background: var(--md-sys-color-surface-container);
        border: 1px solid var(--md-sys-color-outline-variant);
        border-radius: 16px;
        box-shadow: 0 2px 6px 2px rgba(0, 0, 0, .22), 0 1px 2px rgba(0, 0, 0, .3);
        overflow: hidden;
    }
    .login-head {
        padding: 22px 24px 18px;
        text-align: center;
    }
    .login-head md-icon {
        --md-icon-size: 34px;
        color: var(--md-sys-color-primary);
        margin-bottom: 6px;
    }
    .login-title {
        margin: 0;
        font-size: 19px;
        font-weight: 600;
        letter-spacing: -0.2px;
    }
    .login-sub {
        margin: 4px 0 0;
        font-size: 12px;
        color: var(--md-sys-color-on-surface-variant);
    }
    .login-body { padding: 4px 24px 24px; }
    .login-field { width: 100%; margin-bottom: 14px; }
    .login-error {
        display: flex;
        align-items: flex-start;
        gap: 7px;
        background: var(--md-sys-color-error-container);
        color: var(--md-sys-color-on-error-container);
        border-radius: 8px;
        padding: 9px 11px;
        font-size: 12px;
        margin-bottom: 14px;
    }
    .login-error md-icon { --md-icon-size: 17px; flex: none; }
    .login-submit { width: 100%; }
    .login-foot {
        text-align: center;
        font-size: 11px;
        color: var(--md-sys-color-on-surface-variant);
        margin-top: 16px;
    }
</style>
@endpush

@section('content')
<div class="login-wrap">
    <div>
        <div class="login-card">
            <div class="login-head">
                <md-icon>terminal</md-icon>
                <h1 class="login-title">Command Audit</h1>
                <p class="login-sub">Log command &amp; reasoning AI agent</p>
            </div>

            <div class="login-body">
                @error('username')
                    <div class="login-error" role="alert">
                        <md-icon>error</md-icon>
                        <span>{{ $message }}</span>
                    </div>
                @enderror

                <form method="POST" action="{{ route('login.post') }}" id="login-form">
                    @csrf

                    <md-outlined-text-field
                        class="login-field"
                        label="Username"
                        name="username"
                        value="{{ old('username') }}"
                        required
                        autofocus
                        autocomplete="username">
                        <md-icon slot="leading-icon">person</md-icon>
                    </md-outlined-text-field>

                    <md-outlined-text-field
                        class="login-field"
                        id="pw"
                        label="Password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password">
                        <md-icon slot="leading-icon">lock</md-icon>
                        <md-icon-button toggle slot="trailing-icon" id="pw-toggle"
                                       aria-label="Tampilkan password" type="button">
                            <md-icon>visibility</md-icon>
                            <md-icon slot="selected">visibility_off</md-icon>
                        </md-icon-button>
                    </md-outlined-text-field>

                    <md-filled-button type="submit" class="login-submit" id="login-btn">
                        Masuk
                        <md-icon slot="icon">login</md-icon>
                    </md-filled-button>
                </form>
            </div>
        </div>

        <p class="login-foot">log.fagamby.cyou · akses terbatas</p>
    </div>
</div>

<script type="module">
    // Reveal password
    const pw = document.getElementById('pw');
    const toggle = document.getElementById('pw-toggle');
    if (pw && toggle) {
        toggle.addEventListener('click', (e) => {
            e.preventDefault();
            pw.type = toggle.selected ? 'text' : 'password';
        });
    }

    // Submit: Material Web button di dalam form butuh trigger manual + cegah double submit
    const form = document.getElementById('login-form');
    const btn = document.getElementById('login-btn');
    if (form && btn) {
        btn.addEventListener('click', () => {
            if (form.reportValidity()) {
                btn.disabled = true;
                form.submit();
            }
        });
        form.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                btn.click();
            }
        });
    }
</script>
@endsection
