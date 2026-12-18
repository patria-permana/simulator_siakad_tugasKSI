@extends('layouts.app')

@section('title', 'Detail Tugas - '.$tugas->judul)

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">{{ $tugas->judul }}</h2>
            <p class="text-sm text-slate-600">
                {{ $tugas->jadwal?->mataKuliah?->nama_mk }} ({{ $tugas->jadwal?->kode_mk }}) &middot;
                {{ $tugas->jadwal?->kelas?->nama_kelas }} &middot; {{ $tugas->jadwal?->dosen?->nama_lengkap }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Deadline: {{ $tugas->deadline?->format('d-m-Y H:i') ?? 'Tanpa batas' }}</p>
            @if($tugas->deskripsi)
                <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $tugas->deskripsi }}</p>
            @endif
        </div>

        @if($pengumpulanSaya || auth()->user()->mahasiswa)
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Pengumpulan Anda</h3>
                @if($pengumpulanSaya)
                    <p class="text-sm text-slate-700">
                        Berkas: <a href="{{ $pengumpulanSaya->file_url }}" target="_blank" rel="noopener" class="text-indigo-600 hover:underline">Lihat berkas</a>
                        &middot; Dikumpulkan {{ $pengumpulanSaya->submitted_at?->format('d-m-Y H:i') }}
                        &middot; Nilai: {{ $pengumpulanSaya->nilai_tugas !== null ? number_format($pengumpulanSaya->nilai_tugas, 2) : 'Belum dinilai' }}
                    </p>
                @else
                    <p class="mb-3 text-sm text-slate-500">Anda belum mengumpulkan tugas ini.</p>
                @endif
                <form method="POST" action="{{ route('edlink.tugas.kumpul', $tugas) }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Unggah Berkas (maks 10MB)</label>
                        <input type="file" name="file" required class="text-sm">
                    </div>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        {{ $pengumpulanSaya ? 'Kumpul Ulang' : 'Kumpulkan Tugas' }}
                    </button>
                </form>
            </div>
        @endif

        @if($bisaMenilai)
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">NIM</th>
                            <th class="px-4 py-3">Mahasiswa</th>
                            <th class="px-4 py-3">Waktu Kumpul</th>
                            <th class="px-4 py-3">Berkas</th>
                            <th class="px-4 py-3">Nilai</th>
                            <th class="px-4 py-3 text-right">Beri Nilai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($tugas->pengumpulan as $p)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs">{{ $p->nim }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $p->mahasiswa?->nama }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500">{{ $p->submitted_at?->format('d-m-Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    <a href="{{ $p->file_url }}" target="_blank" rel="noopener" class="text-indigo-600 hover:underline">Unduh</a>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $p->nilai_tugas !== null ? number_format($p->nilai_tugas, 2) : '-' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('edlink.tugas.nilai', $p) }}" class="inline-flex items-center gap-2">
                                        @csrf
                                        <input type="number" name="nilai_tugas" step="0.01" min="0" max="100" value="{{ $p->nilai_tugas }}"
                                               class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-sm">
                                        <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1 text-xs font-medium text-white hover:bg-slate-700">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada mahasiswa yang mengumpulkan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        <a href="{{ route('edlink.tugas.index') }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali</a>
    </div>
@endsection
