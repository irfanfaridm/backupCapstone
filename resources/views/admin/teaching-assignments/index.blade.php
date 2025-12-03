@extends('layouts.admin')
@section('title','Penugasan Mengajar')
@section('content')
    <div class="toolbar">
        <div>
            <div class="title">Penugasan Mengajar</div>
            <div class="muted">
                Penugasan menghubungkan dosen dengan kelas mata kuliah untuk generate jadwal.
                @if(isset($potentialAssignments) && $potentialAssignments > 0)
                    <br><strong>Tip:</strong> Anda bisa auto-generate penugasan dari data dosen yang sudah ada ({{ $potentialAssignments }} kemungkinan penugasan).
                @endif
            </div>
        </div>
        <div style="display:flex; gap:10px;">
            @if(isset($potentialAssignments) && $potentialAssignments > 0)
                <form method="POST" action="{{ route('admin.teaching-assignments.generate') }}" style="display:inline;">
                    @csrf
                    <button class="btn secondary" type="submit" onclick="return confirm('Generate penugasan otomatis dari data dosen dan mata kuliah yang sudah ada?')">Auto Generate</button>
                </form>
            @endif
            <a class="btn" href="{{ route('admin.teaching-assignments.create') }}">Tambah Manual</a>
        </div>
    </div>
    @if(session('success'))<div class="muted">{{ session('success') }}</div>@endif
    <table class="table">
        <thead>
            <tr>
                <th>Dosen</th>
                <th>Mata Kuliah</th>
                <th>Kelas</th>
                <th>Jam/Minggu</th>
                <th style="width:200px">Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse($assignments as $assignment)
            <tr>
                <td>{{ $assignment->lecturer->name }}</td>
                <td>{{ $assignment->courseClass->course->name ?? '-' }} ({{ $assignment->courseClass->course->code ?? '-' }})</td>
                <td>{{ $assignment->courseClass->studentClass->name ?? '-' }}</td>
                <td>{{ $assignment->hours_per_week ?? '-' }}</td>
                <td>
                    <a class="btn secondary" href="{{ route('admin.teaching-assignments.edit', $assignment) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.teaching-assignments.destroy', $assignment) }}" style="display:inline">
                        @csrf @method('DELETE')
                        <button class="btn secondary" onclick="return confirm('Hapus penugasan ini?')">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">Belum ada penugasan mengajar. <a href="{{ route('admin.teaching-assignments.create') }}">Tambah penugasan</a> untuk mulai generate jadwal.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:12px;">{{ $assignments->links() }}</div>
@endsection
