@extends('layouts.admin')

@section('title','Dashboard Admin')

@section('content')
    @php
        $lecturerCount = \App\Models\Models\Lecturer::count();
        $courseCount = \App\Models\Models\Course::count();
        $classCount = \App\Models\Models\StudentClass::count();
        $roomCount = \App\Models\Models\Room::count();
        $assignmentCount = \App\Models\Models\TeachingAssignment::count();
    @endphp

    <section style="padding:28px; border-radius:24px; background:radial-gradient(circle at 10% 20%,rgba(59,130,246,.25),transparent 45%), rgba(15,23,42,.65); border:1px solid rgba(148,163,184,.15); box-shadow:0 40px 120px rgba(2,6,23,.35); margin-bottom:28px;">
        <div style="display:flex; flex-wrap:wrap; gap:22px; align-items:center; justify-content:space-between;">
            <div style="flex:1 1 320px;">
                <div style="display:inline-flex; align-items:center; gap:8px; font-size:13px; letter-spacing:.06em; text-transform:uppercase; background:rgba(15,23,42,.7); padding:6px 12px; border-radius:999px; color:#93c5fd;">Sistem Informasi</div>
                <h1 style="margin:16px 0 10px; font-size:32px;">Dashboard Penjadwalan</h1>
                <p class="muted" style="max-width:480px; line-height:1.6;">
                    Monitoring cepat untuk memastikan data dosen, mata kuliah, kelas, dan ruangan siap sebelum generate jadwal otomatis.
                </p>
                <div style="margin-top:20px; display:flex; gap:12px; flex-wrap:wrap;">
                    <a href="{{ route('admin.schedule.index') }}" class="btn" style="padding:12px 22px;">Buka Generator</a>
                    <a href="{{ route('admin.rules') }}" class="btn secondary" style="padding:12px 22px;">Lihat Aturan</a>
                </div>
            </div>
            <div style="flex:1 1 280px; display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px;">
                <div style="background:rgba(2,6,23,.8); border:1px solid rgba(148,163,184,.15); border-radius:18px; padding:18px;">
                    <div class="muted" style="font-size:12px; letter-spacing:.04em; text-transform:uppercase;">Dosen</div>
                    <div style="font-size:28px; font-weight:700;">{{ $lecturerCount }}</div>
                </div>
                <div style="background:rgba(2,6,23,.8); border:1px solid rgba(148,163,184,.15); border-radius:18px; padding:18px;">
                    <div class="muted" style="font-size:12px; letter-spacing:.04em; text-transform:uppercase;">Mata Kuliah</div>
                    <div style="font-size:28px; font-weight:700;">{{ $courseCount }}</div>
                </div>
                <div style="background:rgba(2,6,23,.8); border:1px solid rgba(148,163,184,.15); border-radius:18px; padding:18px;">
                    <div class="muted" style="font-size:12px; letter-spacing:.04em; text-transform:uppercase;">Kelas SI</div>
                    <div style="font-size:28px; font-weight:700;">{{ $classCount }}</div>
                </div>
                <div style="background:rgba(2,6,23,.8); border:1px solid rgba(148,163,184,.15); border-radius:18px; padding:18px;">
                    <div class="muted" style="font-size:12px; letter-spacing:.04em; text-transform:uppercase;">Ruangan</div>
                    <div style="font-size:28px; font-weight:700;">{{ $roomCount }}</div>
                </div>
            </div>
        </div>
    </section>

    <section style="display:grid; gap:18px; grid-template-columns:repeat(auto-fit,minmax(240px,1fr));">
        <div class="card" style="border-radius:18px; padding:20px; background:rgba(15,23,42,.8); border:1px solid rgba(148,163,184,.2);">
            <div class="title">Kelola Dosen</div>
            <p class="muted">Input jenis dosen, batas SKS, dan mata kuliah yang diampu.</p>
            <a href="{{ route('admin.lecturers.index') }}" class="btn" style="margin-top:12px;">Masuk Modul</a>
        </div>
        <div class="card" style="border-radius:18px; padding:20px; background:rgba(15,23,42,.8); border:1px solid rgba(148,163,184,.2);">
            <div class="title">Mata Kuliah</div>
            <p class="muted">Atur SKS, semester, serta hubungan dengan kelas.</p>
            <a href="{{ route('admin.courses.index') }}" class="btn" style="margin-top:12px;">Masuk Modul</a>
        </div>
        <div class="card" style="border-radius:18px; padding:20px; background:rgba(15,23,42,.8); border:1px solid rgba(148,163,184,.2);">
            <div class="title">Kelas &amp; Angkatan</div>
            <p class="muted">Kelompokkan kelas berdasarkan tingkat (1–4) untuk mapping jadwal.</p>
            <a href="{{ route('admin.classes.index') }}" class="btn" style="margin-top:12px;">Masuk Modul</a>
        </div>
        <div class="card" style="border-radius:18px; padding:20px; background:rgba(15,23,42,.8); border:1px solid rgba(148,163,184,.2);">
            <div class="title">Ruangan &amp; Gedung</div>
            <p class="muted">Verifikasi kapasitas &amp; kode ruangan di GKU, TULT, dan Gedung B.</p>
            <a href="{{ route('admin.rooms.index') }}" class="btn" style="margin-top:12px;">Masuk Modul</a>
        </div>
        <div class="card" style="border-radius:18px; padding:20px; background:rgba(15,23,42,.8); border:1px solid rgba(148,163,184,.2);">
            <div class="title">Aturan Prodi</div>
            <p class="muted">Pastikan constraint terbaru dipahami sebelum generate jadwal.</p>
            <a href="{{ route('admin.rules') }}" class="btn" style="margin-top:12px;">Lihat Detail</a>
        </div>
    </section>
@endsection
