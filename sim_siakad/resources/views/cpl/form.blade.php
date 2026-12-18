@extends('layouts.app')

@section('title', $item->exists ? 'Ubah CPL' : 'Tambah CPL')

@section('content')
    <form method="POST" action="{{ $item->exists ? route('akademik.cpl.update', $item) : route('akademik.cpl.store') }}"
          class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @if($item->exists)
            @method('PUT')
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Program Studi</label>
                <select name="id_prodi" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($prodi as $p)
                        <option value="{{ $p->id_prodi }}" @selected((string) old('id_prodi', $item->id_prodi) === (string) $p->id_prodi)>{{ $p->nama_prodi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Kode CPL</label>
                <input type="text" name="kode_cpl" value="{{ old('kode_cpl', $item->kode_cpl) }}" required maxlength="20" placeholder="CPL-1"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium text-slate-700">Kategori</label>
                <select name="kategori" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($kategori as $k)
                        <option value="{{ $k->value }}" @selected(old('kategori', $item->kategori?->value) === $k->value)>{{ $k->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium text-slate-700">Deskripsi</label>
                <textarea name="deskripsi" rows="4" required
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('deskripsi', $item->deskripsi) }}</textarea>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            <a href="{{ route('akademik.cpl.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
        </div>
    </form>
@endsection
