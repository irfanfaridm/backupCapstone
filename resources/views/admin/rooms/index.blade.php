@extends('layouts.admin')
@section('title','Kelola Ruangan')
@section('content')
    <div class="toolbar">
        <div>
            <div class="title">Data Ruangan</div>
            <div class="muted">Kelola ruangan dan kapasitas.</div>
        </div>
        <a class="btn" href="{{ route('admin.rooms.create') }}">Tambah</a>
    </div>
    @if(session('success'))<div class="muted">{{ session('success') }}</div>@endif
    <table class="table">
        <thead><tr><th>Gedung</th><th>Kode</th><th>Kapasitas</th><th style=\"width:200px\">Aksi</th></tr></thead>
        <tbody>
        @forelse($rooms as $r)
            <tr>
                <td>{{ $r->building?->name }}</td>
                <td>{{ $r->code }}</td>
                <td>{{ $r->capacity }}</td>
                <td>
                    <a class="btn secondary" href="{{ route('admin.rooms.edit',$r) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.rooms.destroy',$r) }}" style="display:inline">@csrf @method('DELETE')<button class="btn secondary" onclick="return confirm('Hapus?')">Hapus</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:12px;">{{ $rooms->links() }}</div>
@endsection
