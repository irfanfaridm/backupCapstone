@extends('layouts.admin')

@section('title','Dashboard Admin')

@section('content')
    <div class="grid">
        <div class="card">
            <div class="title">Dosen</div>
            <div class="muted">Kelola daftar dosen dan aturan SKS.</div>
            <a href="{{ route('admin.lecturers.index') }}" class="btn">Kelola Dosen</a>
        </div>
        <div class="card">
            <div class="title">Mata Kuliah</div>
            <div class="muted">Kelola daftar mata kuliah & SKS.</div>
            <a href="{{ route('admin.courses.index') }}" class="btn">Kelola Mata Kuliah</a>
        </div>
        <div class="card">
            <div class="title">Kelas</div>
            <div class="muted">Kelola kelas berdasarkan tingkat (1-4).</div>
            <a href="{{ route('admin.classes.index') }}" class="btn">Kelola Kelas</a>
        </div>
        <div class="card">
            <div class="title">Ruangan</div>
            <div class="muted">Kelola ruangan dan kapasitas.</div>
            <a href="{{ route('admin.rooms.index') }}" class="btn">Kelola Ruangan</a>
        </div>
        <div class="card">
            <div class="title">Generate Jadwal</div>
            <div class="muted">Susun jadwal otomatis berbasis constraint.</div>
            <a href="{{ route('admin.schedule.index') }}" class="btn">Buka Generator</a>
        </div>
    </div>
@endsection
