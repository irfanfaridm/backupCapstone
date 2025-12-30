@extends('layouts.admin')
@section('title','Edit Kelas')
@section('content')
    <div class="title">Edit Kelas</div>
    @if(session('error'))<div class="muted" style="color:red;padding:8px;background:#ffe6e6;border-radius:4px;margin-bottom:12px;">{{ session('error') }}</div>@endif
    <form class="form" method="POST" action="{{ route('admin.classes.update', $class) }}">
        @csrf @method('PUT')
        <div class="field">
            <label class="label">PRODI (Program Study)</label>
            <input class="input" name="prodi" value="{{ old('prodi', $class->prodi) }}" placeholder="Contoh: S1 SISTEM INFORMASI" required>
            @error('prodi')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label class="label">Angkatan (Tahun Masuk)</label>
            <input class="input" type="number" name="angkatan" value="{{ old('angkatan', $class->angkatan) }}" placeholder="Contoh: 2020" min="2000" max="2100" required>
            @error('angkatan')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label class="label">Tipe Kelas</label>
            <select class="input" name="tipe_kelas" required>
                <option value="">Pilih Tipe Kelas</option>
                <option value="REG" {{ old('tipe_kelas', $class->tipe_kelas) == 'REG' ? 'selected' : '' }}>Regular (REG)</option>
                <option value="INT" {{ old('tipe_kelas', $class->tipe_kelas) == 'INT' ? 'selected' : '' }}>International (INT)</option>
                <option value="EKSTENSI" {{ old('tipe_kelas', $class->tipe_kelas) == 'EKSTENSI' ? 'selected' : '' }}>Extension (EKSTENSI)</option>
            </select>
            @error('tipe_kelas')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label class="label">Jumlah Aktif</label>
            <input class="input" type="number" name="jumlah_aktif" value="{{ old('jumlah_aktif', $class->jumlah_aktif) }}" placeholder="0" min="0" required>
            @error('jumlah_aktif')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label class="label">Jumlah Cuti</label>
            <input class="input" type="number" name="jumlah_cuti" value="{{ old('jumlah_cuti', $class->jumlah_cuti) }}" placeholder="0" min="0" required>
            @error('jumlah_cuti')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Simpan</button>
            <a class="btn secondary" href="{{ route('admin.classes.index') }}">Batal</a>
        </div>
    </form>
@endsection
