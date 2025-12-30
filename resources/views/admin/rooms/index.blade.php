@extends('layouts.admin')
@section('title','Kelola Ruangan')
@section('content')
    <div class="toolbar">
        <div>
            <div class="title">Data Ruangan</div>
            <div class="muted">Kelola ruangan dan kapasitas.</div>
        </div>
        <div style="display:flex;gap:8px;">
            <form method="POST" action="{{ route('admin.rooms.import') }}" enctype="multipart/form-data" style="display:inline" id="importForm">
                @csrf
                <input type="file" name="file" accept=".csv,.xlsx,.xls" required style="display:none" id="fileInput" onchange="document.getElementById('importForm').submit()">
                <button type="button" class="btn secondary" onclick="document.getElementById('fileInput').click()">Upload CSV/Excel</button>
            </form>
        <a class="btn" href="{{ route('admin.rooms.create') }}">Tambah</a>
        </div>
    </div>
    @if(session('success'))<div class="muted" style="color:green;padding:8px;background:#e6f7e6;border-radius:4px;margin-bottom:12px;">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="muted" style="color:orange;padding:8px;background:#fff4e6;border-radius:4px;margin-bottom:12px;">{{ session('warning') }}</div>@endif
    @if(session('error'))<div class="muted" style="color:red;padding:8px;background:#ffe6e6;border-radius:4px;margin-bottom:12px;">{{ session('error') }}</div>@endif
    <div style="margin-bottom:12px;padding:12px;background:#f0f8ff;border-radius:4px;font-size:13px;color:#1a1a1a;">
        <strong style="color:#0066cc;">Format CSV/Excel:</strong> <span style="color:#333;">gedung (nama gedung), kode, kapasitas</span>
    </div>
    <table class="table">
        <thead><tr><th>Gedung</th><th>Kode</th><th>Kapasitas</th><th style="width:200px">Aksi</th></tr></thead>
        <tbody>
        @forelse($rooms as $r)
            <tr>
                <td>{{ $r->building?->name }}</td>
                <td>{{ $r->code }}</td>
                <td>{{ $r->capacity }}</td>
                <td>
                    <a class="btn secondary" href="{{ route('admin.rooms.edit',$r) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.rooms.destroy',$r) }}" style="display:inline">@csrf @method('DELETE')<button class="btn secondary" onclick="return confirm('Hapus?')">Hapus</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Belum ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if($rooms->hasPages())
        <div style="margin-top:16px; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
            <div class="muted" style="font-size:13px;">
                Menampilkan {{ $rooms->firstItem() }}-{{ $rooms->lastItem() }} dari {{ $rooms->total() }} ruangan
            </div>
            <div style="display:flex; gap:8px;">
                @if($rooms->onFirstPage())
                    <button class="btn secondary" disabled>&laquo; Previous</button>
                @else
                    <a class="btn secondary" href="{{ $rooms->previousPageUrl() }}">&laquo; Previous</a>
                @endif

                @if($rooms->hasMorePages())
                    <a class="btn" href="{{ $rooms->nextPageUrl() }}">Next &raquo;</a>
                @else
                    <button class="btn secondary" disabled>Next &raquo;</button>
                @endif
            </div>
        </div>
    @endif
@endsection
