@extends('layouts.admin')
@section('title','Edit Kelas')
@section('content')
    <div class="title">Edit Kelas</div>
    <form class="form" method="POST" action="{{ route('admin.classes.update', $class) }}">
        @csrf @method('PUT')
        <div class="field">
            <label class="label">Nama Kelas</label>
            <input class="input" name="name" value="{{ old('name', $class->name) }}" placeholder="Contoh: Kelas A, Kelas B" required>
            @error('name')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label class="label">Tingkat</label>
            <select class="input" name="level" required>
                <option value="">Pilih Tingkat</option>
                <option value="1" {{ old('level', $class->level) == '1' ? 'selected' : '' }}>Tingkat 1 (Semester 1-2)</option>
                <option value="2" {{ old('level', $class->level) == '2' ? 'selected' : '' }}>Tingkat 2 (Semester 3-4)</option>
                <option value="3" {{ old('level', $class->level) == '3' ? 'selected' : '' }}>Tingkat 3 (Semester 5-6)</option>
                <option value="4" {{ old('level', $class->level) == '4' ? 'selected' : '' }}>Tingkat 4 (Semester 7-8)</option>
            </select>
            @error('level')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label class="label">Deskripsi (Opsional)</label>
            <textarea class="input" name="description" rows="3" placeholder="Deskripsi kelas...">{{ old('description', $class->description) }}</textarea>
            @error('description')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Simpan</button>
            <a class="btn secondary" href="{{ route('admin.classes.index') }}">Batal</a>
        </div>
    </form>
@endsection
