<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1359a5">
    <title>Masuk | Pandawa Mobile</title>
    <style>
        *{box-sizing:border-box}body{display:grid;min-height:100vh;place-items:center;margin:0;padding:18px;background:radial-gradient(circle at 85% 12%,#dcecff 0,transparent 30%),linear-gradient(155deg,#eaf2fc,#f6f8fb 58%,#fff);color:#172b45;font-family:Arial,sans-serif}
        .login-card{width:min(100%,410px);overflow:hidden;border:1px solid #e1e9f2;border-radius:22px;background:#fff;box-shadow:0 18px 50px #173a641c}
        .login-brand{padding:27px 24px 23px;background:linear-gradient(135deg,#103e77,#176dc0 70%,#2d8ed5);color:#fff}
        .login-brand img{width:58px;height:58px;margin-bottom:15px;padding:5px;border:1px solid #ffffff66;border-radius:16px;background:#fff;object-fit:contain}
        .login-brand h1{margin:0;color:#fff;font-size:24px}.login-brand p{margin:7px 0 0;color:#dcecff;font-size:12px;line-height:1.5}
        .login-alert{margin:14px 22px 0;padding:10px;border-radius:9px;background:#fff0f1;color:#963941;font-size:12px}
        .login-card form{margin:19px 22px 0}.login-group{margin-bottom:14px}.login-group label{display:block;margin-bottom:6px;font-size:12px;font-weight:bold}
        .login-input{width:100%;height:46px;padding:10px 12px;border:1px solid #d6e1ed;border-radius:10px;background:#fff;font-size:14px}.login-input:focus{outline:0;border-color:#1359a5;box-shadow:0 0 0 3px #1359a51c}
        .login-submit{width:100%;height:47px;margin-top:5px;border:0;border-radius:11px;background:linear-gradient(115deg,#176dc0,#103e77);color:#fff;font-weight:bold;cursor:pointer}
        .login-foot{margin:18px 22px 22px;color:#8290a1;text-align:center;font-size:11px}
    </style>
</head>
<body>
    @php($mobileSetting = \App\Models\Setting::first())
    <main class="login-card">
        <header class="login-brand">
            <img src="{{ asset($mobileSetting?->path_logo ?: 'logo.png') }}" alt="">
            <h1>Pandawa Mobile</h1>
            <p>Presensi, perizinan, dan reimbursement pribadi pegawai.</p>
        </header>
        @if(session('error'))<div class="login-alert" role="alert">{{ session('error') }}</div>@endif
        @if(session('success'))<div class="login-alert" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="login-alert" role="alert">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('mobile.authenticate') }}">
            @csrf
            <div class="login-group"><label for="username">Username</label><input id="username" class="login-input" type="text" name="username" value="{{ old('username') }}" autocomplete="username" required autofocus></div>
            <div class="login-group"><label for="password">Password</label><input id="password" class="login-input" type="password" name="password" autocomplete="current-password" required></div>
            <button type="submit" class="login-submit">Masuk</button>
        </form>
        <p class="login-foot">Akses khusus pegawai yang ditautkan oleh administrator.</p>
    </main>
</body>
</html>
