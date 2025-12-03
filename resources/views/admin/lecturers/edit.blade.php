@extends('layouts.admin')
@section('title','Edit Dosen')
@section('content')
    <div class="title">Edit Dosen</div>
    <form class="form" method="POST" action="{{ route('admin.lecturers.update',$lecturer) }}">@csrf @method('PUT')
        <div class="field">
            <label class="label">Kode Dosen</label>
            <input class="input" name="kode_dosen" value="{{ old('kode_dosen',$lecturer->kode_dosen) }}" required>
        </div>
        <div class="field">
            <label class="label">Mata Kuliah Diampu</label>
            <select class="select" name="course_ids[]" multiple size="6">
                @foreach($courses as $c)
                    <option value="{{ $c->id }}" @selected(in_array($c->id,$selected))>{{ $c->code }} - {{ $c->name }}</option>
                @endforeach
            </select>
            <div class="muted">Tahan Ctrl (Windows) / Cmd (Mac) untuk memilih lebih dari satu.</div>
        </div>
        <div class="field">
            <label class="label">Nama</label>
            <input class="input" name="name" value="{{ old('name',$lecturer->name) }}" required>
        </div>
        <div class="field">
            <label class="label">Jenis Dosen</label>
            <select class="select" name="type" required>
                <option value="struktural" @selected(old('type',$lecturer->type)=='struktural')>Struktural</option>
                <option value="biasa" @selected(old('type',$lecturer->type)=='biasa')>Tetap</option>
                <option value="tidak_tetap" @selected(old('type',$lecturer->type)=='tidak_tetap')>Luar Biasa</option>
            </select>
        </div>
        <div class="field">
            <label class="label">Maksimal SKS</label>
            <input class="input" type="number" name="max_sks" value="{{ old('max_sks',$lecturer->max_sks) }}" min="1">
        </div>
        <div class="field">
            <label class="label">Maksimal Mata Kuliah per Hari</label>
            <input class="input" type="number" name="max_courses_per_day" value="{{ old('max_courses_per_day',$lecturer->max_courses_per_day) }}" min="1">
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Simpan</button>
            <a class="btn secondary" href="{{ route('admin.lecturers.index') }}">Batal</a>
        </div>
    </form>
@endsection
