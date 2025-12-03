<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin · Jadwal Perkuliahan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root{
            --bg:#020617;
            --panel:#040b1b;
            --muted:#8ea0c2;
            --accent:#60a5fa;
            --accent-strong:#3b82f6;
            --danger:#f87171;
        }
        *,*::before,*::after{box-sizing:border-box;}
        body{
            margin:0;
            min-height:100vh;
            font-family:'Inter',system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;
            background:radial-gradient(circle at 10% 20%,rgba(59,130,246,.3),transparent 45%),
                       radial-gradient(circle at 80% 0,rgba(56,189,248,.22),transparent 40%),
                       linear-gradient(160deg,#030712 0%,#020617 100%);
            color:#e2e8f0;
        }
        .shell{
            min-height:100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            padding:28px;
        }
        .panel{
            width:100%;
            max-width:960px;
            display:grid;
            grid-template-columns:1.05fr 0.95fr;
            border-radius:28px;
            overflow:hidden;
            background:rgba(4,11,27,.65);
            border:1px solid rgba(148,163,184,.18);
            box-shadow:0 40px 120px rgba(15,23,42,.55);
            backdrop-filter:blur(20px);
        }
        .panel__intro{
            padding:48px;
            background:radial-gradient(180% 120% at 0% 0%,rgba(96,165,250,.4),transparent),
                       linear-gradient(145deg,#0f172a 0%,#020617 70%);
            position:relative;
            isolation:isolate;
        }
        .panel__intro::after{
            content:'';
            position:absolute;
            inset:32px;
            border:1px solid rgba(148,163,184,.2);
            border-radius:22px;
            opacity:.35;
        }
        .badge{
            display:inline-flex;
            align-items:center;
            gap:6px;
            padding:6px 12px;
            border-radius:999px;
            background:rgba(15,23,42,.55);
            color:#cbd5f5;
            font-size:12px;
            letter-spacing:.04em;
            text-transform:uppercase;
            margin-bottom:32px;
        }
        .title{
            font-size:34px;
            line-height:1.2;
            margin:0 0 12px;
        }
        .subtitle{
            color:var(--muted);
            max-width:360px;
            font-size:15px;
            margin:0 0 36px;
        }
        .stats{
            display:grid;
            grid-template-columns:repeat(3,minmax(0,1fr));
            gap:16px;
        }
        .stat{
            padding:16px 18px;
            border-radius:18px;
            background:rgba(15,23,42,.7);
            border:1px solid rgba(148,163,184,.18);
        }
        .stat label{
            font-size:12px;
            color:var(--muted);
            letter-spacing:.05em;
        }
        .stat strong{
            display:block;
            font-size:20px;
            margin-top:6px;
        }
        .panel__form{
            padding:48px;
            background:linear-gradient(180deg,rgba(15,23,42,.94) 0%,rgba(2,6,23,.98) 100%);
        }
        .form-head{
            margin-bottom:24px;
        }
        form{
            display:grid;
            gap:18px;
        }
        label{
            font-size:13px;
            color:#94a3b8;
            display:block;
            margin-bottom:6px;
        }
        .input{
            width:100%;
            border-radius:14px;
            border:1px solid rgba(148,163,184,.18);
            background:#050c1e;
            color:#f8fafc;
            font-size:14px;
            padding:13px 16px;
            outline:none;
            transition:border-color .2s, box-shadow .2s, transform .1s;
        }
        .input:focus{
            border-color:var(--accent);
            box-shadow:0 0 0 4px rgba(59,130,246,.25);
        }
        .btn{
            margin-top:8px;
            border:none;
            border-radius:16px;
            padding:15px 18px;
            font-size:15px;
            font-weight:600;
            color:#021631;
            background:linear-gradient(135deg,var(--accent),var(--accent-strong));
            cursor:pointer;
            transition:transform .1s, box-shadow .2s;
            box-shadow:0 15px 35px rgba(59,130,246,.35);
        }
        .btn:hover{transform:translateY(-2px);}
        .btn:active{transform:translateY(0);}
        .error{
            background:rgba(248,113,113,.12);
            border:1px solid rgba(248,113,113,.4);
            color:#fecaca;
            padding:12px 14px;
            border-radius:14px;
            font-size:13px;
            margin-bottom:8px;
        }
        .hint{
            margin-top:14px;
            font-size:13px;
            color:var(--muted);
            text-align:center;
        }
        .hint span{
            padding:4px 10px;
            border-radius:999px;
            background:rgba(15,23,42,.65);
            border:1px solid rgba(148,163,184,.25);
            margin-left:6px;
            color:#e2e8f0;
        }
        @media(max-width:940px){
            .panel{grid-template-columns:1fr;}
            .panel__intro{order:2;text-align:center;}
            .panel__intro::after{display:none;}
        }
        @media(max-width:600px){
            .shell{padding:20px;}
            .panel__intro,.panel__form{padding:32px 24px;}
            .stats{grid-template-columns:repeat(2,minmax(0,1fr));}
        }
    </style>
</head>
<body>
<main class="shell">
    <section class="panel">
        <div class="panel__intro">
            <div class="badge">Sistem Informasi</div>
            <h1 class="title">Penjadwalan perkuliahan Sistem Informasi.</h1>
            <p class="subtitle">
                Dashboard untuk memastikan jadwal dosen, kelas, dan ruangan di SI selalu sinkron serta patuh aturan fakultas.
            </p>
            @php
                $classCount = \App\Models\Models\StudentClass::count();
                $lecturerCount = \App\Models\Models\Lecturer::count();
                $buildingCount = \App\Models\Models\Building::count();
            @endphp
            <div class="stats">
                <div class="stat">
                    <label>Kelas Aktif</label>
                    <strong>{{ $classCount }}</strong>
                </div>
                <div class="stat">
                    <label>Dosen Terdaftar</label>
                    <strong>{{ $lecturerCount }}</strong>
                </div>
                <div class="stat">
                    <label>Gedung Terhubung</label>
                    <strong>{{ $buildingCount }}</strong>
                </div>
            </div>
        </div>
        <div class="panel__form">
            <div class="form-head">
                <h2 style="margin:0 0 6px;font-size:24px;">Login Admin</h2>
                <p style="margin:0;color:var(--muted);font-size:14px;">Silakan masuk menggunakan kredensial resmi.</p>
            </div>

            @if ($errors->any())
                <div class="error">
                    {{ $errors->first() }}
                </div>
            @endif
            
            @if (session('error'))
                <div class="error">
                    {{ session('error') }}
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
                <button class="btn" type="submit">Masuk ke Dashboard</button>
            </form>
            <div class="hint">Default akses demo<span>admin@example.com / password</span></div>
        </div>
    </section>
</main>
</body>
</html>

