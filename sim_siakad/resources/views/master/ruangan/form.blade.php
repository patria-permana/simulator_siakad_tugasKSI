@extends('layouts.app')

@section('title', $item->exists ? 'Ubah Ruangan' : 'Tambah Ruangan')

@section('content')
    <form method="POST" action="{{ $item->exists ? route('master.ruangan.update', $item) : route('master.ruangan.store') }}"
          class="max-w-xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @if($item->exists)
            @method('PUT')
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Kode Ruangan</label>
                <input type="text" name="kode_ruang" value="{{ old('kode_ruang', $item->kode_ruang) }}" required maxlength="20"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Kapasitas</label>
                <input type="number" name="kapasitas" value="{{ old('kapasitas', $item->kapasitas ?? 40) }}" required min="1" max="500"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium text-slate-700">Nama Ruangan</label>
                <input type="text" name="nama_ruang" value="{{ old('nama_ruang', $item->nama_ruang) }}" required maxlength="100"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium text-slate-700">Gedung</label>
                <input type="text" name="gedung" value="{{ old('gedung', $item->gedung) }}" maxlength="50"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            <a href="{{ route('master.ruangan.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
        </div>
    </form>
@endsection
