@extends('layouts.app')

@section('title', $item->exists ? 'Ubah Program Studi' : 'Tambah Program Studi')

@section('content')
    <form method="POST" action="{{ $item->exists ? route('master.prodi.update', $item) : route('master.prodi.store') }}"
          class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @if($item->exists)
            @method('PUT')
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Kode Prodi</label>
                <input type="text" name="kode_prodi" value="{{ old('kode_prodi', $item->kode_prodi) }}" required maxlength="15"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Jenjang</label>
                <select name="jenjang" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($jenjang as $j)
                        <option value="{{ $j->value }}" @selected(old('jenjang', $item->jenjang?->value) === $j->value)>{{ $j->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium text-slate-700">Nama Program Studi</label>
                <input type="text" name="nama_prodi" value="{{ old('nama_prodi', $item->nama_prodi) }}" required maxlength="100"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium text-slate-700">Ketua Program Studi (Kaprodi)</label>
                <select name="nidn_kaprodi" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">- Belum ditentukan -</option>
                    @foreach($dosen as $d)
                        <option value="{{ $d->nidn }}" @selected((string) old('nidn_kaprodi', $item->nidn_kaprodi) === $d->nidn)>{{ $d->nama_lengkap }} ({{ $d->nidn }})</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            <a href="{{ route('master.prodi.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
        </div>
    </form>
@endsection
