@extends('layouts.admin')
@section('title','Kelola Mata Kuliah')
@section('content')
    <div class="toolbar">
        <div>
            <div class="title">Data Mata Kuliah</div>
            <div class="muted">Kelola daftar mata kuliah & SKS.</div>
        </div>
        <div style="display:flex;gap:8px;">
            <form method="POST" action="{{ route('admin.courses.import') }}" enctype="multipart/form-data" style="display:inline" id="importForm">
                @csrf
                <input type="file" name="file" accept=".csv,.xlsx,.xls" required style="display:none" id="fileInput" onchange="document.getElementById('importForm').submit()">
                <button type="button" class="btn secondary" onclick="document.getElementById('fileInput').click()">Upload CSV/Excel</button>
            </form>
        <a class="btn" href="{{ route('admin.courses.create') }}">Tambah</a>
        </div>
    </div>
    @if(session('success'))<div class="muted" style="color:green;padding:8px;background:#e6f7e6;border-radius:4px;margin-bottom:12px;">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="muted" style="color:orange;padding:8px;background:#fff4e6;border-radius:4px;margin-bottom:12px;">{{ session('warning') }}</div>@endif
    @if(session('error'))<div class="muted" style="color:red;padding:8px;background:#ffe6e6;border-radius:4px;margin-bottom:12px;">{{ session('error') }}</div>@endif
    <div style="margin-bottom:12px;padding:12px;background:#f0f8ff;border-radius:4px;font-size:13px;color:#1a1a1a;">
        <strong style="color:#0066cc;">Format CSV/Excel:</strong> <span style="color:#333;">kode, nama, sks, semester, koordinator_kode (opsional)</span>
    </div>
    <table class="table">
        <thead><tr><th>Kode</th><th>Nama</th><th>SKS</th><th>Semester</th><th>KOOR</th><th style="width:200px">Aksi</th></tr></thead>
        <tbody>
        @forelse($courses as $c)
            <tr>
                <td>{{ $c->code }}</td>
                <td>{{ $c->name }}</td>
                <td>{{ $c->sks }}</td>
                <td>{{ $c->semester }}</td>
                <td>
                    @if($c->koordinator)
                        <span class="muted">{{ $c->koordinator->kode_dosen }}</span> - {{ $c->koordinator->name }}
                    @else
                        <span class="muted">-</span>
                    @endif
                </td>
                <td>
                    <a class="btn secondary" href="{{ route('admin.courses.edit',$c) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.courses.destroy',$c) }}" style="display:inline">@csrf @method('DELETE')<button class="btn secondary" onclick="return confirm('Hapus?')">Hapus</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:12px;">{{ $courses->links() }}</div>
@endsection
