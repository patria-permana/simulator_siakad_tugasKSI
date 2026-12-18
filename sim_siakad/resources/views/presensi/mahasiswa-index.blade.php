@extends('layouts.app')

@section('title', 'Presensi Saya')

@section('content')
    <div class="space-y-6">
        @forelse($presensi as $idJdwl => $items)
            @php
                $jadwal = $items->first()->jadwal;
                $rekap = $items->countBy(fn ($p) => $p->status_kehadiran->value);
            @endphp
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">{{ $jadwal?->mataKuliah?->nama_mk }}</h3>
                        <p class="text-xs text-slate-500">{{ $jadwal?->dosen?->nama_lengkap }} &middot; {{ $jadwal?->hari?->value }} {{ substr($jadwal?->jam_mulai ?? '', 0, 5) }}-{{ substr($jadwal?->jam_selesai ?? '', 0, 5) }}</p>
                    </div>
                    <div class="flex flex-wrap gap-1 text-xs">
                        @foreach(['Hadir', 'Izin', 'Sakit', 'Alfa'] as $status)
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-700">{{ $status }}: {{ $rekap[$status] ?? 0 }}</span>
                        @endforeach
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-3 py-2">Pertemuan</th>
                                <th class="px-3 py-2">Tanggal</th>
                                <th class="px-3 py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($items->sortBy('pertemuan_ke') as $p)
                                <tr>
                                    <td class="px-3 py-2">Ke-{{ $p->pertemuan_ke }}</td>
                                    <td class="px-3 py-2 text-slate-600">{{ $p->tanggal?->format('d-m-Y') }}</td>
                                    <td class="px-3 py-2">
                                        <span class="rounded-full px-2 py-0.5 text-xs font-medium
                                            {{ $p->status_kehadiran->value === 'Hadir' ? 'bg-emerald-100 text-emerald-700' : ($p->status_kehadiran->value === 'Alfa' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                            {{ $p->status_kehadiran->value }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">Belum ada data presensi.</div>
        @endforelse
    </div>
@endsection
