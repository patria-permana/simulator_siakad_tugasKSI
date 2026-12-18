@extends('layouts.app')

@section('title', 'Kelola Nilai - '.$jadwal->mataKuliah?->nama_mk)

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5">
            <div>
                <h2 class="text-base font-semibold text-slate-900">{{ $jadwal->mataKuliah?->nama_mk }} ({{ $jadwal->kode_mk }})</h2>
                <p class="text-sm text-slate-600">{{ $jadwal->dosen?->nama_lengkap }} &middot; {{ $jadwal->kelas?->nama_kelas }}</p>
                <p class="text-xs text-slate-500">{{ $jadwal->semester?->nama_semester }}</p>
            </div>
            <form method="POST" action="{{ route('nilai.release-all', $jadwal) }}" onsubmit="return confirm('Rilis semua nilai lengkap pada jadwal ini ke mahasiswa?')">
                @csrf
                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Rilis Semua Nilai</button>
            </form>
        </div>

        <div class="rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-xs text-indigo-900">
            <strong>Ketentuan Penilaian Kampus:</strong>
            Bobot Tugas {{ config('siakad.nilai.bobot.tugas') }}% | UTS {{ config('siakad.nilai.bobot.uts') }}% | UAS {{ config('siakad.nilai.bobot.uas') }}%.
            Skala: A &ge; 85, A- &ge; 80, B+ &ge; 75, B &ge; 70, B- &ge; 65, C+ &ge; 60, C &ge; 55, D &ge; 40, E &lt; 40.
            Nilai yang dikunci tidak dapat diubah dosen. Nilai hanya dapat dirilis jika nilai huruf sudah terisi.
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-3 py-3">NIM</th>
                        <th class="px-3 py-3">Nama</th>
                        <th class="px-3 py-3 text-center">Tugas</th>
                        <th class="px-3 py-3 text-center">UTS</th>
                        <th class="px-3 py-3 text-center">UAS</th>
                        <th class="px-3 py-3 text-center">Akhir</th>
                        <th class="px-3 py-3 text-center">Huruf</th>
                        <th class="px-3 py-3 text-center">Status</th>
                        <th class="px-3 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($details as $detail)
                        @php $nilai = $detail->nilai; @endphp
                        <tr>
                            <td class="px-3 py-2 font-mono text-xs">{{ $detail->krs?->mahasiswa?->nim }}</td>
                            <td class="px-3 py-2">{{ $detail->krs?->mahasiswa?->nama }}</td>
                            <td class="px-3 py-2 text-center">{{ $nilai?->nilai_tugas !== null ? number_format($nilai->nilai_tugas, 2) : '-' }}</td>
                            <td class="px-3 py-2 text-center">{{ $nilai?->nilai_uts !== null ? number_format($nilai->nilai_uts, 2) : '-' }}</td>
                            <td class="px-3 py-2 text-center">{{ $nilai?->nilai_uas !== null ? number_format($nilai->nilai_uas, 2) : '-' }}</td>
                            <td class="px-3 py-2 text-center">{{ $nilai?->nilai_akhir !== null ? number_format($nilai->nilai_akhir, 2) : '-' }}</td>
                            <td class="px-3 py-2 text-center font-semibold">{{ $nilai?->nilai_huruf ?? '-' }}</td>
                            <td class="px-3 py-2 text-center text-xs">
                                @if(! $nilai)
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-500">Belum ada</span>
                                @else
                                    @if($nilai->is_locked)
                                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-rose-700">Terkunci</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-600">Terbuka</span>
                                    @endif
                                    @if($nilai->is_released)
                                        <span class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 text-emerald-700">Dirilis {{ $nilai->released_at?->format('d-m-Y H:i') }}</span>
                                    @else
                                        <span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-amber-700">Belum rilis</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-3 py-2 text-right">
                                @if($nilai)
                                    @if($nilai->is_locked)
                                        <form method="POST" action="{{ route('nilai.unlock', $nilai) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-amber-600 hover:underline">Buka Kunci</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('nilai.lock', $nilai) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-rose-600 hover:underline">Kunci</button>
                                        </form>
                                    @endif
                                    @unless($nilai->is_released)
                                        <form method="POST" action="{{ route('nilai.release', $nilai) }}" class="ml-2 inline">
                                            @csrf
                                            <button type="submit" class="text-emerald-600 hover:underline">Rilis</button>
                                        </form>
                                    @endunless
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-6 text-center text-slate-500">Belum ada mahasiswa dengan KRS disetujui pada jadwal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <a href="{{ route('nilai.index') }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali ke daftar jadwal</a>
    </div>
@endsection
