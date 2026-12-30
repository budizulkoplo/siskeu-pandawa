<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1359a5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="/pandawa-mobile.webmanifest">
    <link rel="apple-touch-icon" href="/pandawa-mobile-icons/icon-192.png">
    <title>@yield('title', 'Pandawa Mobile')</title>
    <style>
        :root{--blue:#1359a5;--blue-dark:#103e77;--blue-soft:#eaf2fc;--ink:#172b45;--muted:#708096;--line:#e4ebf3;--page:#f3f7fc;--white:#fff;--red:#b64049}
        *{box-sizing:border-box}
        body{min-height:100vh;margin:0;background:var(--page);color:var(--ink);font:14px Arial,sans-serif}
        a{color:var(--blue);text-decoration:none}
        button,input,select,textarea{font:inherit}
        .mobile-shell{width:min(100%,560px);min-height:100vh;margin:auto;padding-bottom:calc(76px + env(safe-area-inset-bottom));background:var(--page)}
        .mobile-topbar{position:sticky;top:0;z-index:4;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 17px;background:linear-gradient(115deg,var(--blue-dark),#1975c9);color:#fff;box-shadow:0 4px 15px #103e7726}
        .mobile-topbar-actions{display:flex;align-items:center;gap:7px}.mobile-topbar-actions form{margin:0}
        .mobile-pwa-install{display:inline-flex;min-height:34px;align-items:center;gap:5px;padding:7px 10px;border:1px solid #ffffff66;border-radius:999px;background:#ffffff1a;color:#fff;font-size:10px;font-weight:bold;white-space:nowrap;cursor:pointer}
        .mobile-pwa-install svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        .mobile-install-help{padding:10px 16px;background:#eaf2fc;color:#244a76;font-size:11px;line-height:1.5}.mobile-install-help[hidden]{display:none}
        .mobile-brand{display:flex;align-items:center;gap:10px;min-width:0;color:#fff}
        .mobile-brand img{width:38px;height:38px;border-radius:11px;background:#fff;object-fit:contain}
        .mobile-brand strong,.mobile-brand small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .mobile-brand strong{font-size:15px}.mobile-brand small{margin-top:3px;color:#d9eaff;font-size:11px}
        .mobile-logout{padding:8px 11px;border:1px solid #ffffff66;border-radius:999px;background:#ffffff1a;color:white;font-size:11px;font-weight:bold}
        .mobile-content{padding:17px 16px 27px}
        .mobile-heading{margin:2px 2px 15px}.mobile-heading h1{margin:0;color:#153a68;font-size:23px}.mobile-heading p{margin:6px 0 0;color:var(--muted);font-size:12px;line-height:1.5}
        .mobile-card{margin-bottom:13px;padding:16px;border:1px solid var(--line);border-radius:16px;background:var(--white);box-shadow:0 6px 18px #204a7610}
        .mobile-card h2{margin:0 0 12px;color:#1c3e66;font-size:14px}
        .mobile-row{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:11px 0;border-bottom:1px solid #eff3f8}.mobile-row:last-child{padding-bottom:0;border-bottom:0}
        .mobile-row-copy{min-width:0}.mobile-row-copy strong,.mobile-row-copy small{display:block}.mobile-row-copy strong{font-size:12px;line-height:1.45;overflow-wrap:anywhere}.mobile-row-copy small{margin-top:4px;color:var(--muted);font-size:11px;line-height:1.5}
        .mobile-pill{display:inline-flex;flex:0 0 auto;padding:6px 9px;border-radius:999px;background:var(--blue-soft);color:var(--blue);font-size:10px;font-weight:bold}
        .mobile-pill.pending{background:#fff4d5;color:#8a6500}.mobile-pill.rejected{background:#fff0f1;color:var(--red)}.mobile-pill.approved{background:#e8f7ed;color:#267747}
        .mobile-alert{margin:0 0 12px;padding:11px 12px;border-radius:10px;font-size:12px;line-height:1.5}.mobile-alert.success{background:#eaf7ed;color:#286341}.mobile-alert.error{background:#fff0f1;color:#963941}
        .mobile-form-group{margin-bottom:12px}.mobile-form-group label{display:block;margin-bottom:6px;color:#4f627a;font-size:12px;font-weight:bold}
        .mobile-input{display:block;width:100%;min-height:44px;padding:10px 11px;border:1px solid #d6e1ed;border-radius:10px;background:#fff;color:var(--ink)}
        textarea.mobile-input{min-height:88px;resize:vertical}.mobile-input:focus{outline:0;border-color:var(--blue);box-shadow:0 0 0 3px #1359a51c}
        .mobile-meta{display:grid;grid-template-columns:1fr 1fr;gap:9px}
        .mobile-button{display:inline-flex;min-height:45px;align-items:center;justify-content:center;padding:10px 14px;border:0;border-radius:11px;background:linear-gradient(115deg,#176dc0,var(--blue-dark));color:#fff;font-size:12px;font-weight:bold;cursor:pointer}
        .mobile-button.secondary{border:1px solid var(--line);background:#fff;color:var(--blue);box-shadow:none}.mobile-button.block{width:100%}
        .mobile-help{display:block;margin-top:6px;color:var(--muted);font-size:11px;line-height:1.5}
        .mobile-shortcuts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px;margin-bottom:14px}
        .mobile-shortcut{display:grid;min-height:87px;align-content:center;justify-items:center;gap:9px;padding:10px 5px;border:1px solid var(--line);border-radius:14px;background:#fff;color:#24527f;text-align:center;box-shadow:0 4px 13px #204a760a}
        .mobile-shortcut span{display:grid;width:35px;height:35px;place-items:center;border-radius:11px;background:var(--blue-soft);color:var(--blue);font-size:18px;font-weight:bold}.mobile-shortcut strong{font-size:10px}
        .mobile-hero{margin:-17px -16px 15px;padding:23px 19px 19px;border-radius:0 0 24px 24px;background:linear-gradient(135deg,#103e77,#146dc0 72%,#3292df);color:#fff}
        .mobile-hero small{color:#d8eaff;font-size:10px;font-weight:bold;letter-spacing:.5px;text-transform:uppercase}.mobile-hero h1{margin:8px 0 4px;color:#fff;font-size:24px}.mobile-hero p{margin:0;color:#dcecff;font-size:11px}
        .mobile-hero-status{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:18px;padding:13px;border:1px solid #ffffff33;border-radius:14px;background:#0d315744}
        .mobile-stats{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;margin-bottom:14px}.mobile-stat{padding:13px;border:1px solid var(--line);border-radius:13px;background:#fff}.mobile-stat small,.mobile-stat strong{display:block}.mobile-stat small{color:var(--muted);font-size:10px}.mobile-stat strong{margin-top:6px;color:var(--blue-dark);font-size:15px}
        .mobile-empty{padding:17px 9px;color:var(--muted);text-align:center;font-size:12px}
        .mobile-nav{position:fixed;right:0;bottom:0;left:0;z-index:5;display:grid;width:min(100%,560px);grid-template-columns:repeat(4,1fr);margin:auto;padding:8px 5px calc(8px + env(safe-area-inset-bottom));border-top:1px solid var(--line);background:#fffffffa;box-shadow:0 -4px 15px #204a760d}
        .mobile-nav a{padding:7px 2px;border-radius:9px;color:#718096;text-align:center;font-size:9px;font-weight:bold}.mobile-nav a.active{background:var(--blue-soft);color:var(--blue)}
        .mobile-pagination{margin-top:12px;font-size:12px}.mobile-pagination nav{width:100%}.mobile-pagination svg{width:15px}
        @media(min-width:700px){body{padding:20px 0}.mobile-shell{min-height:calc(100vh - 40px);overflow:hidden;border:1px solid var(--line);border-radius:20px;box-shadow:0 12px 38px #204a7612}.mobile-topbar{position:relative}.mobile-nav{bottom:20px;border-radius:0 0 20px 20px}}
    </style>
</head>
<body>
    <main class="mobile-shell">
        @php($mobileSetting = \App\Models\Setting::first())
        <header class="mobile-topbar">
            <a class="mobile-brand" href="{{ route('mobile.dashboard') }}">
                <img src="{{ asset($mobileSetting?->path_logo ?: 'logo.png') }}" alt="">
                <span><strong>Pandawa Mobile</strong><small>{{ auth()->user()->name }}</small></span>
            </a>
            <div class="mobile-topbar-actions">
                <button class="mobile-pwa-install" type="button" data-pwa-install aria-label="Install aplikasi Pandawa Mobile">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4"></path><path d="M5 15v5h14v-5"></path></svg>
                    <span>Install</span>
                </button>
                <form method="POST" action="{{ route('mobile.logout') }}">@csrf<button class="mobile-logout" type="submit">Keluar</button></form>
            </div>
        </header>
        <div class="mobile-install-help" data-pwa-install-help role="status" hidden>
            Pilih menu browser <strong>Tambahkan ke layar utama</strong> atau <strong>Install aplikasi</strong> untuk memasang Pandawa Mobile.
        </div>
        <section class="mobile-content">
            @if(session('success'))<div class="mobile-alert success" role="status">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="mobile-alert error" role="alert">{{ session('error') }}</div>@endif
            @if($errors->any())<div class="mobile-alert error" role="alert">{{ $errors->first() }}</div>@endif
            @yield('content')
        </section>
        <nav class="mobile-nav" aria-label="Navigasi mobile">
            <a href="{{ route('mobile.dashboard') }}" class="{{ request()->routeIs('mobile.dashboard') ? 'active' : '' }}">Beranda</a>
            <a href="{{ route('mobile.attendance') }}" class="{{ request()->routeIs('mobile.attendance*') ? 'active' : '' }}">Presensi</a>
            <a href="{{ route('mobile.leave-requests') }}" class="{{ request()->routeIs('mobile.leave-requests*') ? 'active' : '' }}">Perizinan</a>
            <a href="{{ route('mobile.reimbursements') }}" class="{{ request()->routeIs('mobile.reimbursements*') ? 'active' : '' }}">Reimbursement</a>
        </nav>
    </main>
    <script>
        (function () {
            const installButton = document.querySelector('[data-pwa-install]');
            const installHelp = document.querySelector('[data-pwa-install-help]');
            let deferredInstallPrompt = null;

            function isInstalled() {
                return window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
            }

            function hideInstallButton() {
                installButton.hidden = true;
                installHelp.hidden = true;
                deferredInstallPrompt = null;
            }

            if (isInstalled()) {
                hideInstallButton();
            }

            window.addEventListener('beforeinstallprompt', function (event) {
                if (isInstalled()) {
                    hideInstallButton();
                    return;
                }

                event.preventDefault();
                deferredInstallPrompt = event;
            });

            installButton.addEventListener('click', async function () {
                if (!deferredInstallPrompt) {
                    installHelp.hidden = false;
                    return;
                }

                const installPrompt = deferredInstallPrompt;
                deferredInstallPrompt = null;
                try {
                    await installPrompt.prompt();
                    const choice = await installPrompt.userChoice;
                    if (choice.outcome === 'accepted') {
                        hideInstallButton();
                    } else {
                        installHelp.hidden = false;
                    }
                } catch (error) {
                    console.error('Prompt instalasi Pandawa Mobile gagal.', error);
                    installHelp.hidden = false;
                }
            });

            window.addEventListener('appinstalled', hideInstallButton);

            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register('/pandawa-mobile-sw.js', { scope: '/' })
                        .catch((error) => console.error('Service worker Pandawa Mobile gagal didaftarkan.', error));
                });
            }
        }());
    </script>
</body>
</html>
