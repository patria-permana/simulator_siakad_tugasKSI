@extends('layouts.app')

@section('title', $item->exists ? 'Ubah Semester' : 'Tambah Semester')

@section('content')
    <form method="POST" action="{{ $item->exists ? route('master.semester.update', $item) : route('master.semester.store') }}"
          class="max-w-xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @if($item->exists)
            @method('PUT')
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Kode Periode</label>
                <input type="text" name="kode_periode" value="{{ old('kode_periode', $item->kode_periode) }}" required maxlength="10" placeholder="20261"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Nama Semester</label>
                <input type="text" name="nama_semester" value="{{ old('nama_semester', $item->nama_semester) }}" required maxlength="50" placeholder="Ganjil 2026/2027"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            <a href="{{ route('master.semester.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
        </div>
    </form>
@endsection
