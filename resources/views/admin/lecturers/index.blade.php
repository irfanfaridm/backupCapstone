@extends('layouts.admin')
@section('title','Kelola Dosen')
@section('content')
    <div class="toolbar">
        <div>
            <div class="title">Data Dosen</div>
            <div class="muted">Kelola daftar dosen dan aturan SKS.</div>
        </div>
        <div style="display:flex;gap:8px;">
            <form method="POST" action="{{ route('admin.lecturers.import') }}" enctype="multipart/form-data" style="display:inline" id="importForm">
                @csrf
                <input type="file" name="file" accept=".csv,.xlsx,.xls" required style="display:none" id="fileInput" onchange="document.getElementById('importForm').submit()">
                <button type="button" class="btn secondary" onclick="document.getElementById('fileInput').click()">Upload CSV/Excel</button>
            </form>
        <a class="btn" href="{{ route('admin.lecturers.create') }}">Tambah</a>
        </div>
    </div>
    @if(session('success'))<div class="muted" style="color:green;padding:8px;background:#e6f7e6;border-radius:4px;margin-bottom:12px;">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="muted" style="color:orange;padding:8px;background:#fff4e6;border-radius:4px;margin-bottom:12px;">{{ session('warning') }}</div>@endif
    @if(session('error'))<div class="muted" style="color:red;padding:8px;background:#ffe6e6;border-radius:4px;margin-bottom:12px;">{{ session('error') }}</div>@endif
    <div style="margin-bottom:12px;padding:12px;background:#f0f8ff;border-radius:4px;font-size:13px;color:#1a1a1a;">
        <strong style="color:#0066cc;">Format CSV/Excel:</strong> <span style="color:#333;">kode_dosen (atau kode), nama, jenis (struktural/tetap/luar biasa, opsional), max_sks (opsional), max_courses_per_day (opsional), mata_kuliah (kode dipisah koma, opsional)</span>
        <br><small style="color:#666;">Kolom wajib: kode_dosen/kode, nama. Kolom lainnya opsional dengan nilai default.</small>
    </div>
    <table class="table">
        <thead><tr><th>Kode Dosen</th><th>Nama</th><th>Jenis</th><th>Mata Kuliah</th><th>Max SKS</th><th>Max/Hari</th><th style="width:200px">Aksi</th></tr></thead>
        <tbody>
        @forelse($lecturers as $l)
            <tr>
                <td>{{ $l->kode_dosen }}</td>
                <td>{{ $l->name }}</td>
                <td>{{ $l->type_label }}</td>
                <td>
                    @if($l->courses->isEmpty())
                        <span class="muted">-</span>
                    @else
                        {{ $l->courses->pluck('name')->join(', ') }}
                    @endif
                </td>
                <td>{{ $l->max_sks }}</td>
                <td>{{ $l->max_courses_per_day }}</td>
                <td>
                    <a class="btn secondary" href="{{ route('admin.lecturers.edit',$l) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.lecturers.destroy',$l) }}" style="display:inline">@csrf @method('DELETE')<button class="btn secondary" onclick="return confirm('Hapus?')">Hapus</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:12px;">{{ $lecturers->links() }}</div>
@endsection
