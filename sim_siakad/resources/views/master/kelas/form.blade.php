@extends('layouts.app')

@section('title', $item->exists ? 'Ubah Kelas' : 'Tambah Kelas')

@section('content')
    <form method="POST" action="{{ $item->exists ? route('master.kelas.update', $item) : route('master.kelas.store') }}"
          class="max-w-xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @if($item->exists)
            @method('PUT')
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Kode Kelas</label>
                <input type="text" name="kode_kls" value="{{ old('kode_kls', $item->kode_kls) }}" required maxlength="20"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Angkatan</label>
                <input type="number" name="angkatan" value="{{ old('angkatan', $item->angkatan ?? date('Y')) }}" required min="2000" max="2100"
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
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Nama Kelas</label>
                <input type="text" name="nama_kelas" value="{{ old('nama_kelas', $item->nama_kelas) }}" required maxlength="50"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            <a href="{{ route('master.kelas.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
        </div>
    </form>
@endsection
