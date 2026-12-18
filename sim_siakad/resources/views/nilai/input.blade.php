@extends('layouts.app')

@section('title', 'Input Nilai - '.$jadwal->mataKuliah?->nama_mk)

@section('content')
    <div class="space-y-5">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">{{ $jadwal->mataKuliah?->nama_mk }} ({{ $jadwal->kode_mk }})</h2>
            <p class="text-sm text-slate-600">
                {{ $jadwal->kelas?->nama_kelas }} &middot; {{ $jadwal->hari->value }} {{ substr($jadwal->jam_mulai, 0, 5) }}-{{ substr($jadwal->jam_selesai, 0, 5) }} &middot; {{ $jadwal->ruangan?->nama_ruang }}
            </p>
            <p class="text-xs text-slate-500">{{ $jadwal->semester?->nama_semester }}</p>
        </div>

        <div class="rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-xs text-indigo-900">
            <p class="font-semibold">Ketentuan Penilaian Kampus</p>
            <p class="mt-1">
                Bobot: Tugas {{ $bobot['tugas'] }}% &middot; UTS {{ $bobot['uts'] }}% &middot; UAS {{ $bobot['uas'] }}%.
                Nilai akhir dihitung hanya jika ketiga komponen telah diisi.
            </p>
            <p class="mt-1">
                Skala:
                @foreach($skala as $s)
                    <span class="mr-2">{{ $s['huruf'] }} &ge; {{ rtrim(rtrim(number_format($s['min'], 2, '.', ''), '0'), '.') }} ({{ number_format($s['bobot'], 2) }})</span>
                @endforeach
            </p>
        </div>

        @if(! $jendela)
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                Saat ini di luar jadwal <strong>Input Nilai</strong> yang dibuka admin akademik. Nilai tidak dapat disimpan.
            </div>
        @else
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                Jendela input nilai dibuka sampai <strong>{{ $jendela->tanggal_selesai->format('d-m-Y H:i') }}</strong>.
            </div>
        @endif

        <form method="POST" action="{{ route('nilai.simpan', $jadwal) }}" class="space-y-4">
            @csrf
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-3 py-3">NIM</th>
                            <th class="px-3 py-3">Nama</th>
                            <th class="px-3 py-3">Tugas ({{ $bobot['tugas'] }}%)</th>
                            <th class="px-3 py-3">UTS ({{ $bobot['uts'] }}%)</th>
                            <th class="px-3 py-3">UAS ({{ $bobot['uas'] }}%)</th>
                            <th class="px-3 py-3 text-center">Akhir</th>
                            <th class="px-3 py-3 text-center">Huruf</th>
                            <th class="px-3 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($details as $detail)
                            @php
                                $nilai = $detail->nilai;
                                $terkunci = (bool) $nilai?->is_locked;
                                $nonaktif = ! $jendela || $terkunci;
                            @endphp
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">{{ $detail->krs?->mahasiswa?->nim }}</td>
                                <td class="px-3 py-2">{{ $detail->krs?->mahasiswa?->nama }}</td>
                                <td class="px-3 py-2">
                                    <input type="number" step="0.01" min="0" max="100"
                                           name="nilai[{{ $detail->id_krs_detail }}][nilai_tugas]"
                                           value="{{ old('nilai.'.$detail->id_krs_detail.'.nilai_tugas', $nilai?->nilai_tugas) }}"
                                           @disabled($nonaktif)
                                           class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-sm disabled:bg-slate-100">
                                </td>
                                <td class="px-3 py-2">
                                    <input type="number" step="0.01" min="0" max="100"
                                           name="nilai[{{ $detail->id_krs_detail }}][nilai_uts]"
                                           value="{{ old('nilai.'.$detail->id_krs_detail.'.nilai_uts', $nilai?->nilai_uts) }}"
                                           @disabled($nonaktif)
                                           class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-sm disabled:bg-slate-100">
                                </td>
                                <td class="px-3 py-2">
                                    <input type="number" step="0.01" min="0" max="100"
                                           name="nilai[{{ $detail->id_krs_detail }}][nilai_uas]"
                                           value="{{ old('nilai.'.$detail->id_krs_detail.'.nilai_uas', $nilai?->nilai_uas) }}"
                                           @disabled($nonaktif)
                                           class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-sm disabled:bg-slate-100">
                                </td>
                                <td class="px-3 py-2 text-center">{{ $nilai?->nilai_akhir !== null ? number_format($nilai->nilai_akhir, 2) : '-' }}</td>
                                <td class="px-3 py-2 text-center font-semibold">{{ $nilai?->nilai_huruf ?? '-' }}</td>
                                <td class="px-3 py-2 text-center text-xs">
                                    @if($terkunci)
                                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-rose-700">Terkunci</span>
                                    @elseif($nilai?->is_released)
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-emerald-700">Dirilis</span>
                                    @elseif($nilai)
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-600">Tersimpan</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-500">Belum diisi</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Belum ada mahasiswa dengan KRS disetujui pada jadwal ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($details->isNotEmpty() && $jendela)
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Nilai</button>
            @endif
        </form>

        <a href="{{ route('nilai.index') }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali ke daftar jadwal</a>
    </div>
@endsection
