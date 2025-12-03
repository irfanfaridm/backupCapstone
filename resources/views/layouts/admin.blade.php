<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title','Admin')</title>
    <style>
        :root{--bg:#0f172a;--bg2:#0b1220;--card:#111827;--muted:#94a3b8;--primary:#22d3ee;--primary2:#38bdf8;--text:#e5e7eb}
        body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial;margin:0;background:var(--bg);color:var(--text)}
        .nav{position:sticky;top:0;background:var(--bg2);border-bottom:1px solid rgba(148,163,184,.15);padding:12px 18px;display:flex;align-items:center;gap:14px;z-index:10}
        .brand{font-weight:800;color:var(--primary2);text-decoration:none}
        .nav a{color:#cbd5e1;text-decoration:none;padding:8px 12px;border-radius:10px}
        .nav a:hover{background:#0e1525}
        .nav a.active{background:#111827;color:#e5e7eb}
        .nav .spacer{flex:1}
        .btn{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,var(--primary),var(--primary2));color:#05131f;border:none;border-radius:10px;padding:10px 14px;font-weight:800;cursor:pointer;text-decoration:none;box-shadow:0 8px 24px rgba(34,211,238,.22)}
        .btn.secondary{background:#1f2937;color:#e5e7eb;box-shadow:none}
        .container{max-width:1100px;margin:0 auto;padding:28px}
        .title{font-weight:800;font-size:22px;margin:0 0 6px}
        .muted{color:var(--muted);font-size:13px}
        .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px}
        .card{background:var(--card);border:1px solid rgba(148,163,184,.15);border-radius:14px;padding:16px}
        .table{width:100%;border-collapse:collapse;background:var(--card);border:1px solid rgba(148,163,184,.15);border-radius:12px;overflow:hidden}
        .table th,.table td{padding:12px 14px;border-bottom:1px solid rgba(148,163,184,.12);text-align:left}
        .table th{color:#cbd5e1;font-weight:700;background:#0e1525}
        .toolbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
        .form{background:var(--card);border:1px solid rgba(148,163,184,.15);border-radius:14px;padding:18px;max-width:760px}
        .field{margin:10px 0}
        .label{display:block;margin:0 0 6px;color:#cbd5e1;font-size:13px}
        .input,.select{width:100%;padding:12px 14px;border-radius:10px;background:#0b1220;border:1px solid rgba(148,163,184,.2);color:var(--text);outline:none}
        .input:focus,.select:focus{border-color:var(--primary2);box-shadow:0 0 0 3px rgba(56,189,248,.15)}
        .form-actions{display:flex;gap:10px;margin-top:14px}
        .link{color:var(--primary2);text-decoration:none}
    </style>
</head>
<body>
	<nav class="nav">
		<a class="brand" href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
		<a href="{{ route('admin.dashboard') }}" class="@if(request()->routeIs('admin.dashboard')) active @endif">Dashboard</a>
		<a href="{{ route('admin.lecturers.index') }}" class="@if(request()->is('admin/lecturers*')) active @endif">Dosen</a>
		<a href="{{ route('admin.courses.index') }}" class="@if(request()->is('admin/courses*')) active @endif">Mata Kuliah</a>
		<a href="{{ route('admin.classes.index') }}" class="@if(request()->is('admin/classes*')) active @endif">Kelas</a>
		<a href="{{ route('admin.rooms.index') }}" class="@if(request()->is('admin/rooms*')) active @endif">Ruangan</a>
		<a href="{{ route('admin.rules') }}" class="@if(request()->routeIs('admin.rules')) active @endif">Aturan</a>
		<div class="spacer"></div>
		<form method="POST" action="{{ route('logout') }}">@csrf
			<button type="submit">Logout</button>
		</form>
	</nav>
	<div class="container">
		@yield('content')
	</div>
</body>
</html>
