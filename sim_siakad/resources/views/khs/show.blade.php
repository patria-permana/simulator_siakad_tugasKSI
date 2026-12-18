@extends('layouts.app')

@section('title', 'KHS '.$khs->nim.' - '.$khs->semester?->nama_semester)

@section('content')
    <div class="space-y-5">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">{{ $khs->mahasiswa?->nama }} ({{ $khs->nim }})</h2>
                    <p class="text-sm text-slate-600">{{ $khs->mahasiswa?->prodi?->nama_prodi }} &middot; {{ $khs->semester?->nama_semester }}</p>
                    <p class="text-xs text-slate-500">Kode KRS: {{ $khs->kode_krs }}</p>
                </div>
                <div class="flex gap-4 text-center">
                    <div class="rounded-lg bg-slate-50 px-4 py-2">
                        <p class="text-xs text-slate-500">Total SKS</p>
                        <p class="text-xl font-bold text-slate-900">{{ $khs->total_sks }}</p>
                    </div>
                    <div class="rounded-lg bg-slate-50 px-4 py-2">
                        <p class="text-xs text-slate-500">IPS</p>
                        <p class="text-xl font-bold text-slate-900">{{ number_format($khs->ips, 2) }}</p>
                    </div>
                    <div class="rounded-lg bg-slate-50 px-4 py-2">
                        <p class="text-xs text-slate-500">IPK</p>
                        <p class="text-xl font-bold text-slate-900">{{ number_format($khs->ipk, 2) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kode MK</th>
                        <th class="px-4 py-3">Mata Kuliah</th>
                        <th class="px-4 py-3 text-center">SKS</th>
                        <th class="px-4 py-3 text-center">Tugas</th>
                        <th class="px-4 py-3 text-center">UTS</th>
                        <th class="px-4 py-3 text-center">UAS</th>
                        <th class="px-4 py-3 text-center">Akhir</th>
                        <th class="px-4 py-3 text-center">Huruf</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($khs->krs?->detail ?? [] as $detail)
                        @php $nilai = $detail->nilai; @endphp
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $detail->jadwal?->kode_mk }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $detail->jadwal?->mataKuliah?->nama_mk }}</td>
                            <td class="px-4 py-3 text-center">{{ $detail->jadwal?->mataKuliah?->sks }}</td>
                            <td class="px-4 py-3 text-center">{{ $nilai?->nilai_tugas !== null ? number_format($nilai->nilai_tugas, 2) : '-' }}</td>
                            <td class="px-4 py-3 text-center">{{ $nilai?->nilai_uts !== null ? number_format($nilai->nilai_uts, 2) : '-' }}</td>
                            <td class="px-4 py-3 text-center">{{ $nilai?->nilai_uas !== null ? number_format($nilai->nilai_uas, 2) : '-' }}</td>
                            <td class="px-4 py-3 text-center">{{ $nilai?->nilai_akhir !== null ? number_format($nilai->nilai_akhir, 2) : '-' }}</td>
                            <td class="px-4 py-3 text-center font-semibold">{{ $nilai?->nilai_huruf ?? 'Belum dirilis' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Tidak ada mata kuliah pada KRS ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <a href="{{ route('akademik.khs.index') }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali ke daftar KHS</a>
    </div>
@endsection
