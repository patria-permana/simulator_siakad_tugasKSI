@extends('layouts.app')

@section('title', 'Kelola Ujian CBT - '.$jadwal->mataKuliah?->nama_mk)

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
                        <th class="px-4 py-3">Judul Ujian</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Waktu Mulai</th>
                        <th class="px-4 py-3 text-center">Durasi</th>
                        <th class="px-4 py-3 text-center">Soal</th>
                        <th class="px-4 py-3 text-center">Peserta</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($ujian as $u)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $u->judul_ujian }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $u->jenis->value }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $u->waktu_mulai->format('d-m-Y H:i') }}</td>
                            <td class="px-4 py-3 text-center">{{ $u->durasi_menit }} menit</td>
                            <td class="px-4 py-3 text-center">{{ $u->soal_count }}</td>
                            <td class="px-4 py-3 text-center">{{ $u->hasil_count }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('cbt.show', $u) }}" class="text-indigo-600 hover:underline">Soal & Hasil</a>
                                <a href="{{ route('cbt.edit', $u) }}" class="ml-2 text-slate-600 hover:underline">Ubah</a>
                                <form method="POST" action="{{ route('cbt.destroy', $u) }}" class="ml-2 inline" onsubmit="return confirm('Hapus ujian ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada ujian CBT.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('cbt.store', $jadwal) }}" class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
            @csrf
            <h3 class="text-sm font-semibold text-slate-900">Buat Ujian CBT</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Judul Ujian</label>
                    <input type="text" name="judul_ujian" value="{{ old('judul_ujian') }}" required maxlength="150"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Jenis</label>
                    <select name="jenis" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($jenis as $j)
                            <option value="{{ $j->value }}" @selected(old('jenis') === $j->value)>{{ $j->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Durasi (menit)</label>
                    <input type="number" name="durasi_menit" value="{{ old('durasi_menit', 60) }}" required min="1" max="600"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Waktu Mulai</label>
                    <input type="datetime-local" name="waktu_mulai" value="{{ old('waktu_mulai', now()->format('Y-m-d\TH:i')) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Buat Ujian</button>
        </form>

        <a href="{{ route('cbt.index') }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali</a>
    </div>
@endsection
