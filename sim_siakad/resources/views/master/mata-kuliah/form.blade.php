@extends('layouts.app')

@section('title', $item->exists ? 'Ubah Mata Kuliah' : 'Tambah Mata Kuliah')

@section('content')
    <form method="POST" action="{{ $item->exists ? route('master.mata-kuliah.update', $item) : route('master.mata-kuliah.store') }}"
          class="max-w-xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @if($item->exists)
            @method('PUT')
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Kode MK</label>
                <input type="text" name="kode_mk" value="{{ old('kode_mk', $item->kode_mk) }}" required maxlength="20"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Program Studi</label>
                <select name="id_prodi" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($prodi as $p)
                        <option value="{{ $p->id_prodi }}" @selected((string) old('id_prodi', $item->id_prodi) === (string) $p->id_prodi)>{{ $p->nama_prodi }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium text-slate-700">Nama Mata Kuliah</label>
                <input type="text" name="nama_mk" value="{{ old('nama_mk', $item->nama_mk) }}" required maxlength="120"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">SKS</label>
                <input type="number" name="sks" value="{{ old('sks', $item->sks ?? 2) }}" required min="1" max="12"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Semester Kurikulum</label>
                <input type="number" name="semester_kurikulum" value="{{ old('semester_kurikulum', $item->semester_kurikulum ?? 1) }}" required min="1" max="14"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            <a href="{{ route('master.mata-kuliah.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
        </div>
    </form>
@endsection
