@extends('layouts.admin')
@section('title','Kelola Kelas')
@section('content')
    <div class="toolbar">
        <div>
            <div class="title">Data Kelas</div>
            <div class="muted">Kelola daftar kelas berdasarkan tingkat.</div>
        </div>
        <a class="btn" href="{{ route('admin.classes.create') }}">Tambah</a>
    </div>
    @if(session('success'))<div class="muted">{{ session('success') }}</div>@endif
    <table class="table">
        <thead>
            <tr>
                <th>Nama Kelas</th>
                <th>Tingkat</th>
                <th>Semester</th>
                <th>Deskripsi</th>
                <th style="width:200px">Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse($classes as $class)
            <tr>
                <td>{{ $class->name }}</td>
                <td>{{ $class->level_name }}</td>
                <td>{{ $class->semester_range }}</td>
                <td>{{ $class->description ? Str::limit($class->description, 50) : '-' }}</td>
                <td>
                    <a class="btn secondary" href="{{ route('admin.classes.edit', $class) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.classes.destroy', $class) }}" style="display:inline">
                        @csrf @method('DELETE')
                        <button class="btn secondary" onclick="return confirm('Hapus kelas ini?')">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Belum ada data kelas.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:12px;">{{ $classes->links() }}</div>
@endsection
