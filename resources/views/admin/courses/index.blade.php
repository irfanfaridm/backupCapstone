@extends('layouts.admin')
@section('title','Kelola Mata Kuliah')
@section('content')
    <div class="toolbar">
        <div>
            <div class="title">Data Mata Kuliah</div>
            <div class="muted">Kelola daftar mata kuliah & SKS.</div>
        </div>
        <a class="btn" href="{{ route('admin.courses.create') }}">Tambah</a>
    </div>
    @if(session('success'))<div class="muted">{{ session('success') }}</div>@endif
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
