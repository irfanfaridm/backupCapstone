<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Jadwal Perkuliahan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --bg:#0f172a; --card:#111827; --muted:#94a3b8; --accent:#22d3ee; --accent2:#38bdf8; }
        *{ box-sizing: border-box; }
        body{ margin:0; background: radial-gradient(1200px 600px at 20% -10%, rgba(34,211,238,.12), transparent), radial-gradient(1200px 600px at 80% 110%, rgba(56,189,248,.12), transparent), var(--bg); color:#e5e7eb; font-family: 'Inter', system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; }
        .container{ min-height: 100vh; display:flex; align-items:center; justify-content:center; padding:24px; }
        .card{ width:100%; max-width: 420px; background: linear-gradient(180deg, rgba(255,255,255,0.04), rgba(255,255,255,0.02)); border:1px solid rgba(148,163,184,.15); border-radius:16px; padding:28px; box-shadow: 0 10px 30px rgba(0,0,0,.35), inset 0 1px 0 rgba(255,255,255,.04); backdrop-filter: blur(6px); }
        .brand{ display:flex; align-items:center; gap:12px; margin-bottom: 18px; }
        .logo{ width:38px; height:38px; border-radius:10px; background: linear-gradient(135deg, var(--accent), var(--accent2)); box-shadow: 0 8px 24px rgba(34,211,238,.25); display:flex; align-items:center; justify-content:center; font-weight:700; color:#0b1220; }
        h1{ font-size:22px; margin:0; }
        p{ margin:6px 0 0; color: var(--muted); font-size: 13px; }
        form{ margin-top: 18px; display:grid; gap:14px; }
        label{ font-size: 13px; color:#cbd5e1; }
        .input{ width:100%; padding:12px 14px; border-radius:10px; background:#0b1220; border:1px solid rgba(148,163,184,.2); color:#e5e7eb; outline:none; transition: border-color .2s, box-shadow .2s; }
        .input:focus{ border-color: var(--accent2); box-shadow: 0 0 0 3px rgba(56,189,248,.15); }
        .actions{ display:flex; align-items:center; justify-content:space-between; margin-top: 4px; }
        .btn{ width:100%; background: linear-gradient(135deg, var(--accent), var(--accent2)); color:#0b1220; border:none; padding:12px 16px; border-radius:10px; font-weight:700; cursor:pointer; transition: transform .06s ease, filter .2s; box-shadow: 0 10px 24px rgba(34,211,238,.25); }
        .btn:hover{ filter: brightness(1.05); }
        .btn:active{ transform: translateY(1px); }
        .hint{ text-align:center; margin-top:12px; color: var(--muted); font-size:12px; }
        .error{ background:#7f1d1d; color:#fecaca; border:1px solid #ef4444; padding:10px 12px; border-radius:10px; font-size:13px; }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <div class="brand">
            <div class="logo">JP</div>
            <div>
                <h1>Login Admin</h1>
                <p>Sistem Penjadwalan Perkuliahan</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="error">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ url('/admin/login') }}">
            @csrf
            <div>
                <label for="email">Email</label>
                <input id="email" class="input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div>
                <label for="password">Password</label>
                <input id="password" class="input" type="password" name="password" required autocomplete="current-password">
            </div>
            <div class="actions">
                <button class="btn" type="submit">Masuk</button>
            </div>
        </form>
        <div class="hint">Gunakan akun admin: admin@example.com / password</div>
    </div>
</div>
</body>
</html>




