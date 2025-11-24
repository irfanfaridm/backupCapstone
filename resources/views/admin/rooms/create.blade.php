@extends('layouts.admin')
@section('title','Tambah Ruangan')
@section('content')
    <div class="title">Tambah Ruangan</div>
    <form class="form" method="POST" action="{{ route('admin.rooms.store') }}">@csrf
        <div class="field">
            <label class="label">Gedung</label>
            <select class="select" name="building_id" required>
                <option value="">- Pilih -</option>
                @foreach($buildings as $b)
                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label class="label">Kode Ruang</label>
            <input class="input" name="code" value="{{ old('code') }}" required>
        </div>
        <div class="field">
            <label class="label">Kapasitas</label>
            <input class="input" type="number" name="capacity" value="{{ old('capacity', 30) }}" min="1" required>
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Simpan</button>
            <a class="btn secondary" href="{{ route('admin.rooms.index') }}">Batal</a>
        </div>
    </form>
@endsection
