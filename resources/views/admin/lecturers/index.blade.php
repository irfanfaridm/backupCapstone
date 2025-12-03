@extends('layouts.admin')
@section('title','Kelola Dosen')
@section('content')
    <div class="toolbar">
        <div>
            <div class="title">Data Dosen</div>
            <div class="muted">Kelola daftar dosen dan aturan SKS.</div>
        </div>
        <a class="btn" href="{{ route('admin.lecturers.create') }}">Tambah</a>
    </div>
    @if(session('success'))<div class="muted">{{ session('success') }}</div>@endif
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
