@extends('layouts.admin')
@section('title','Aturan Penjadwalan')
@section('content')
    <div class="toolbar">
        <div>
            <div class="title">Aturan Penjadwalan Perkuliahan</div>
            <div class="muted">Ringkasan constraint yang diterapkan di sistem penjadwalan SI.</div>
        </div>
    </div>

    <div class="grid">
        <div class="card">
            <div class="title" style="font-size:18px;">Struktural (Dekan, Wadek, Kaprodi, Sekprodi, KaUR)</div>
            <ul style="margin:12px 0 0; padding-left:18px; color:#cbd5e1; line-height:1.5;">
                <li>Dekan &amp; Wadek: maksimal 6 SKS.</li>
                <li>Kaprodi, Sekprodi &amp; KaUR: maksimal 9 SKS.</li>
                <li>Senin 13.30–16.30 wajib kosong (Rapat Koordinasi Akademik).</li>
                <li>Selasa &amp; Rabu full day kosong untuk rapat pimpinan/koordinasi fakultas.</li>
            </ul>
        </div>

        <div class="card">
            <div class="title" style="font-size:18px;">Dosen Tetap</div>
            <ul style="margin:12px 0 0; padding-left:18px; color:#cbd5e1; line-height:1.5;">
                <li>Maksimal 12 SKS, 3 MK berbeda.</li>
                <li>Dalam satu hari maksimal mengajar 3 kelas.</li>
                <li>Jeda antar kelas minimal 15 menit (gedung sama) / 30 menit (beda gedung).</li>
                <li>Jumat pagi (08.00–12.00) dikosongkan untuk koordinasi.</li>
            </ul>
        </div>

        <div class="card">
            <div class="title" style="font-size:18px;">Dosen Luar Biasa</div>
            <ul style="margin:12px 0 0; padding-left:18px; color:#cbd5e1; line-height:1.5;">
                <li>Maksimal 18 SKS, 3 MK berbeda.</li>
                <li>Dalam satu hari maksimal mengajar 3 kelas.</li>
                <li>Hanya dijadwalkan pada Kamis, Jumat, dan Sabtu (sesuai ketersediaan).</li>
                <li>Jeda antar kelas mengikuti aturan 15/30 menit seperti di atas.</li>
            </ul>
        </div>

        <div class="card">
            <div class="title" style="font-size:18px;">Jadwal Mata Kuliah</div>
            <ul style="margin:12px 0 0; padding-left:18px; color:#cbd5e1; line-height:1.5;">
                <li>Slot jam istirahat 11.30–13.00 dihindari.</li>
                <li>Generator akan mencari slot lain jika terjadi benturan aturan.</li>
            </ul>
        </div>

        <div class="card">
            <div class="title" style="font-size:18px;">Jadwal Antar Gedung</div>
            <ul style="margin:12px 0 0; padding-left:18px; color:#cbd5e1; line-height:1.5;">
                <li>Gedung digunakan: TULT, GKU, dan Gedung B (Cacuk).</li>
                <li>GKU prioritas untuk angkatan tingkat 1; lantai 8–9 khusus kelas internasional.</li>
                <li>TULT lantai 9 dan 15 prioritas untuk angkatan tingkat 2 &amp; 3.</li>
                <li>Gedung B/Cacuk prioritas untuk angkatan tingkat 4.</li>
                <li>Jeda antar gedung min. 30 menit untuk dosen dan kelas.</li>
            </ul>
        </div>

        <div class="card">
            <div class="title" style="font-size:18px;">Jadwal Mahasiswa</div>
            <ul style="margin:12px 0 0; padding-left:18px; color:#cbd5e1; line-height:1.5;">
                <li>Dalam satu hari maksimal 3 kelas MK.</li>
                <li>Jeda antar MK sama gedung min. 15 menit; beda gedung min. 30 menit.</li>
                <li>Untuk tingkat 1, tidak disarankan ada jadwal perkuliahan di Sabtu.</li>
            </ul>
        </div>
    </div>
@endsection

