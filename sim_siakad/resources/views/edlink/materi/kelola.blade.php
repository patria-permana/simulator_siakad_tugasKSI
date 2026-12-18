@extends('layouts.app')

@section('title', 'Kelola Materi - '.$jadwal->mataKuliah?->nama_mk)

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">{{ $jadwal->mataKuliah?->nama_mk }} ({{ $jadwal->kode_mk }})</h2>
            <p class="text-sm text-slate-600">{{ $jadwal->kelas?->nama_kelas }} &middot; {{ $jadwal->semester?->nama_semester }}</p>
        </div>

        <div class="space-y-3">
            @forelse($materi as $m)
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <form method="POST" action="{{ route('edlink.materi.update', $m) }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <div class="grid gap-3 sm:grid-cols-4">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Pertemuan Ke</label>
                                <select name="pertemuan_ke" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                    @for($i = 1; $i <= $batasPertemuan; $i++)
                                        <option value="{{ $i }}" @selected((int) $m->pertemuan_ke === $i)>{{ $i }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <label class="mb-1 block text-xs font-medium text-slate-600">Judul</label>
                                <input type="text" name="judul" value="{{ $m->judul }}" required maxlength="150"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                            </div>
                            <div class="sm:col-span-4">
                                <label class="mb-1 block text-xs font-medium text-slate-600">Deskripsi</label>
                                <textarea name="deskripsi" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">{{ $m->deskripsi }}</textarea>
                            </div>
                            <div class="sm:col-span-3">
                                <label class="mb-1 block text-xs font-medium text-slate-600">Ganti Berkas (opsional)</label>
                                <input type="file" name="file" class="w-full text-sm">
                            </div>
                            <div class="flex items-end gap-2">
                                <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-indigo-700">Simpan</button>
                            </div>
                        </div>
                        @if($m->file_url)
                            <p class="text-xs text-slate-500">Berkas saat ini: <a href="{{ $m->file_url }}" target="_blank" class="text-indigo-600 hover:underline">buka</a></p>
                        @endif
                    </form>
                    <form method="POST" action="{{ route('edlink.materi.destroy', $m) }}" class="mt-2" onsubmit="return confirm('Hapus materi ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs text-rose-600 hover:underline">Hapus Materi</button>
                    </form>
                </div>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-500">Belum ada materi.</div>
            @endforelse
        </div>

        <form method="POST" action="{{ route('edlink.materi.store', $jadwal) }}" enctype="multipart/form-data"
              class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
            @csrf
            <h3 class="text-sm font-semibold text-slate-900">Tambah Materi Sesi</h3>
            <div class="grid gap-4 sm:grid-cols-4">
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Pertemuan Ke</label>
                    <select name="pertemuan_ke" required class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                        @for($i = 1; $i <= $batasPertemuan; $i++)
                            <option value="{{ $i }}" @selected((int) old('pertemuan_ke', $materi->count() + 1) === $i)>{{ $i }}</option>
                        @endfor
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Judul</label>
                    <input type="text" name="judul" value="{{ old('judul') }}" required maxlength="150"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-4">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Deskripsi</label>
                    <textarea name="deskripsi" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('deskripsi') }}</textarea>
                </div>
                <div class="sm:col-span-4">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Berkas (opsional, maks 10MB)</label>
                    <input type="file" name="file" class="w-full text-sm">
                </div>
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Materi</button>
        </form>

        <a href="{{ route('edlink.materi.index') }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali</a>
    </div>
@endsection
