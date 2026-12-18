@extends('layouts.app')

@section('title', 'Kelola Tugas - '.$jadwal->mataKuliah?->nama_mk)

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">{{ $jadwal->mataKuliah?->nama_mk }} ({{ $jadwal->kode_mk }})</h2>
            <p class="text-sm text-slate-600">{{ $jadwal->kelas?->nama_kelas }} &middot; {{ $jadwal->semester?->nama_semester }}</p>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Judul</th>
                        <th class="px-4 py-3">Deadline</th>
                        <th class="px-4 py-3 text-center">Pengumpulan</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tugas as $t)
                        <tr>
                            <td class="px-4 py-3">
                                <span class="font-medium text-slate-800">{{ $t->judul }}</span>
                                @if($t->deskripsi)
                                    <p class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($t->deskripsi, 100) }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $t->deadline?->format('d-m-Y H:i') ?? 'Tanpa batas' }}</td>
                            <td class="px-4 py-3 text-center">{{ $t->pengumpulan_count }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('edlink.tugas.show', $t) }}" class="text-indigo-600 hover:underline">Detail & Nilai</a>
                                <form method="POST" action="{{ route('edlink.tugas.destroy', $t) }}" class="ml-2 inline" onsubmit="return confirm('Hapus tugas ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada tugas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('edlink.tugas.store', $jadwal) }}"
              class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
            @csrf
            <h3 class="text-sm font-semibold text-slate-900">Tambah Tugas</h3>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Judul</label>
                <input type="text" name="judul" value="{{ old('judul') }}" required maxlength="150"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Deskripsi</label>
                <textarea name="deskripsi" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('deskripsi') }}</textarea>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Deadline (opsional)</label>
                <input type="datetime-local" name="deadline" value="{{ old('deadline') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Tugas</button>
        </form>

        <a href="{{ route('edlink.tugas.index') }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali</a>
    </div>
@endsection
