@extends('layouts.admin')
@section('title','Edit Mata Kuliah')
@section('content')
    <div class="title">Edit Mata Kuliah</div>
    <form class="form" method="POST" action="{{ route('admin.courses.update',$course) }}">@csrf @method('PUT')
        <div class="field">
            <label class="label">Kode</label>
            <input class="input" name="code" value="{{ old('code',$course->code) }}" required>
        </div>
        <div class="field">
            <label class="label">Nama</label>
            <input class="input" name="name" value="{{ old('name',$course->name) }}" required>
        </div>
        <div class="field">
            <label class="label">SKS</label>
            <input class="input" type="number" name="sks" value="{{ old('sks',$course->sks) }}" min="1" max="6" required>
        </div>
        <div class="field">
            <label class="label">Semester</label>
            <input class="input" type="number" name="semester" value="{{ old('semester',$course->semester) }}" min="1" max="8" required>
        </div>
        <div class="field">
            <label class="label">KOOR (Koordinator)</label>
            <select class="select" name="koordinator_id">
                <option value="">- Pilih Koordinator -</option>
                @foreach($lecturers as $lecturer)
                    <option value="{{ $lecturer->id }}" {{ old('koordinator_id', $course->koordinator_id) == $lecturer->id ? 'selected' : '' }}>
                        {{ $lecturer->kode_dosen }} - {{ $lecturer->name }}
                    </option>
                @endforeach
            </select>
            <div class="muted">Pilih dosen yang menjadi koordinator mata kuliah ini.</div>
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Simpan</button>
            <a class="btn secondary" href="{{ route('admin.courses.index') }}">Batal</a>
        </div>
    </form>
@endsection
