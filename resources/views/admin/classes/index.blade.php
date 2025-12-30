@extends('layouts.admin')
@section('title','Kelola Kelas')
@section('content')
    <div class="toolbar">
        <div>
            <div class="title">Data Kelas</div>
            <div class="muted">Kelola daftar kelas berdasarkan PRODI, Angkatan, dan Tipe Kelas.</div>
        </div>
        <div style="display:flex;gap:8px;">
            <form method="POST" action="{{ route('admin.classes.import') }}" enctype="multipart/form-data" style="display:inline" id="importForm">
                @csrf
                <input type="file" name="file" accept=".csv,.xlsx,.xls" required style="display:none" id="fileInput" onchange="document.getElementById('importForm').submit()">
                <button type="button" class="btn secondary" onclick="document.getElementById('fileInput').click()">Upload CSV/Excel</button>
            </form>
        <a class="btn" href="{{ route('admin.classes.create') }}">Tambah</a>
        </div>
    </div>
    @if(session('success'))<div class="muted" style="color:green;padding:8px;background:#e6f7e6;border-radius:4px;margin-bottom:12px;">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="muted" style="color:orange;padding:8px;background:#fff4e6;border-radius:4px;margin-bottom:12px;">{{ session('warning') }}</div>@endif
    @if(session('error'))<div class="muted" style="color:red;padding:8px;background:#ffe6e6;border-radius:4px;margin-bottom:12px;">{{ session('error') }}</div>@endif
    <div style="margin-bottom:12px;padding:12px;background:#f0f8ff;border-radius:4px;font-size:13px;color:#1a1a1a;">
        <strong style="color:#0066cc;">Format CSV/Excel:</strong> <span style="color:#333;">prodi, angkatan, tipe_kelas (REG/INT/EKSTENSI), jumlah_aktif, jumlah_cuti</span>
    </div>
    <table class="table">
        <thead>
            <tr>
                <th>PRODI</th>
                <th>Angkatan</th>
                <th>Tipe Kelas</th>
                <th>Jumlah Aktif</th>
                <th>Jumlah Cuti</th>
                <th>Total Mahasiswa</th>
                <th style="width:200px">Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse($classes as $class)
            <tr>
                <td>{{ $class->prodi }}</td>
                <td>{{ $class->angkatan }}</td>
                <td>{{ $class->tipe_kelas_name }}</td>
                <td>{{ number_format($class->jumlah_aktif, 0, ',', '.') }}</td>
                <td>{{ number_format($class->jumlah_cuti, 0, ',', '.') }}</td>
                <td><strong>{{ number_format($class->total_mahasiswa, 0, ',', '.') }}</strong></td>
                <td>
                    <a class="btn secondary" href="{{ route('admin.classes.edit', $class) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.classes.destroy', $class) }}" style="display:inline">
                        @csrf @method('DELETE')
                        <button class="btn secondary" onclick="return confirm('Hapus kelas ini?')">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7">Belum ada data kelas.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if($classes->hasPages())
        <div style="margin-top:16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <div style="color:#666;font-size:14px;">
                Menampilkan {{ $classes->firstItem() ?? 0 }}-{{ $classes->lastItem() ?? 0 }} dari {{ $classes->total() }} kelas
            </div>
            <div style="display:flex;gap:8px;align-items:center;">
                @if($classes->onFirstPage())
                    <button class="btn secondary" disabled style="opacity:0.5;cursor:not-allowed;">« Previous</button>
                @else
                    <a href="{{ $classes->previousPageUrl() }}" class="btn secondary">« Previous</a>
                @endif
                
                @if($classes->hasMorePages())
                    <a href="{{ $classes->nextPageUrl() }}" class="btn secondary">Next »</a>
                @else
                    <button class="btn secondary" disabled style="opacity:0.5;cursor:not-allowed;">Next »</button>
                @endif
            </div>
        </div>
    @endif
@endsection
