@extends('layouts.admin')
@section('title','Tambah Dosen')
@section('content')
    <div class="title">Tambah Dosen</div>
    <form class="form" method="POST" action="{{ route('admin.lecturers.store') }}">@csrf
        <div class="field">
            <label class="label">Kode Dosen</label>
            <input class="input" name="kode_dosen" value="{{ old('kode_dosen') }}" required>
        </div>
        <div class="field">
            <label class="label">Mata Kuliah Diampu</label>
            <select class="select" name="course_ids[]" multiple size="6">
                @foreach($courses as $c)
                    <option value="{{ $c->id }}">{{ $c->code }} - {{ $c->name }}</option>
                @endforeach
            </select>
            <div class="muted">Tahan Ctrl (Windows) / Cmd (Mac) untuk memilih lebih dari satu.</div>
        </div>
        <div class="field">
            <label class="label">Nama</label>
            <input class="input" name="name" value="{{ old('name') }}" required>
        </div>
        <div class="field">
            <label class="label">Jenis Dosen</label>
            <select class="select" name="type" required>
                <option value="">- Pilih -</option>
                <option value="struktural">Struktural</option>
                <option value="biasa">Tetap</option>
                <option value="tidak_tetap">Luar Biasa</option>
            </select>
        </div>
        <div class="field">
            <label class="label">Maksimal SKS</label>
            <input class="input" type="number" name="max_sks" value="{{ old('max_sks', 12) }}" min="1">
        </div>
        <div class="field">
            <label class="label">Maksimal Mata Kuliah per Hari</label>
            <input class="input" type="number" name="max_courses_per_day" value="{{ old('max_courses_per_day', 3) }}" min="1">
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Simpan</button>
            <a class="btn secondary" href="{{ route('admin.lecturers.index') }}">Batal</a>
        </div>
    </form>
@endsection
