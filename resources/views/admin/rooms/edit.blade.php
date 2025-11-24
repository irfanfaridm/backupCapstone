@extends('layouts.admin')
@section('title','Edit Ruangan')
@section('content')
    <div class="title">Edit Ruangan</div>
    <form class="form" method="POST" action="{{ route('admin.rooms.update',$room) }}">@csrf @method('PUT')
        <div class="field">
            <label class="label">Gedung</label>
            <select class="select" name="building_id" required>
                @foreach($buildings as $b)
                    <option value="{{ $b->id }}" @selected($b->id==$room->building_id)>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label class="label">Kode Ruang</label>
            <input class="input" name="code" value="{{ old('code',$room->code) }}" required>
        </div>
        <div class="field">
            <label class="label">Kapasitas</label>
            <input class="input" type="number" name="capacity" value="{{ old('capacity',$room->capacity) }}" min="1" required>
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Simpan</button>
            <a class="btn secondary" href="{{ route('admin.rooms.index') }}">Batal</a>
        </div>
    </form>
@endsection
