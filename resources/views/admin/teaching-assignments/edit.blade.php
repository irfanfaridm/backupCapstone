@extends('layouts.admin')
@section('title','Edit Penugasan Mengajar')
@section('content')
    <div class="title">Edit Penugasan Mengajar</div>
    <form class="form" method="POST" action="{{ route('admin.teaching-assignments.update', $teachingAssignment) }}">
        @csrf @method('PUT')
        <div class="field">
            <label class="label">Dosen</label>
            <select class="input" name="lecturer_id" required>
                <option value="">Pilih Dosen</option>
                @foreach($lecturers as $lecturer)
                    <option value="{{ $lecturer->id }}" {{ old('lecturer_id', $teachingAssignment->lecturer_id) == $lecturer->id ? 'selected' : '' }}>
                        {{ $lecturer->name }} ({{ $lecturer->nidn }})
                    </option>
                @endforeach
            </select>
            @error('lecturer_id')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label class="label">Kelas Mata Kuliah</label>
            <select class="input" name="course_class_id" required>
                <option value="">Pilih Kelas Mata Kuliah</option>
                @foreach($courseClasses as $cc)
                    <option value="{{ $cc->id }}" {{ old('course_class_id', $teachingAssignment->course_class_id) == $cc->id ? 'selected' : '' }}>
                        {{ $cc->course->code ?? '-' }} - {{ $cc->course->name ?? '-' }} 
                        @if($cc->studentClass)
                            ({{ $cc->studentClass->name }})
                        @endif
                        @if($cc->class_code)
                            [{{ $cc->class_code }}]
                        @endif
                    </option>
                @endforeach
            </select>
            @error('course_class_id')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label class="label">Jam per Minggu (Opsional)</label>
            <input class="input" type="number" name="hours_per_week" value="{{ old('hours_per_week', $teachingAssignment->hours_per_week) }}" min="1" max="10">
            @error('hours_per_week')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Simpan</button>
            <a class="btn secondary" href="{{ route('admin.teaching-assignments.index') }}">Batal</a>
        </div>
    </form>
@endsection
