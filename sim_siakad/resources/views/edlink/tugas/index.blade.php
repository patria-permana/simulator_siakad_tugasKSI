@extends('layouts.app')

@section('title', 'Tugas EdLink')

@section('content')
    @if($mode === 'mahasiswa')
        <div class="space-y-5">
            @forelse($jadwal as $j)
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <div class="mb-3">
                        <h2 class="text-base font-semibold text-slate-900">{{ $j->mataKuliah?->nama_mk }}</h2>
                        <p class="text-xs text-slate-500">{{ $j->dosen?->nama_lengkap }} &middot; {{ $j->semester?->nama_semester }}</p>
                    </div>
                    @forelse($j->tugas as $t)
                        @php $kumpul = $pengumpulan->get($t->id_tugas); @endphp
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 py-2 text-sm last:border-0">
                            <div>
                                <p class="font-medium text-slate-800">{{ $t->judul }}</p>
                                <p class="text-xs text-slate-500">
                                    Deadline: {{ $t->deadline?->format('d-m-Y H:i') ?? 'Tanpa batas' }}
                                    &middot; Status:
                                    @if($kumpul)
                                        <span class="font-medium text-emerald-700">Terkumpul</span>
                                        @if($kumpul->nilai_tugas !== null) &middot; Nilai: {{ number_format($kumpul->nilai_tugas, 2) }} @endif
                                    @else
                                        <span class="font-medium text-rose-600">Belum dikumpulkan</span>
                                    @endif
                                </p>
                            </div>
                            <a href="{{ route('edlink.tugas.show', $t) }}" class="text-xs font-medium text-indigo-600 hover:underline">Buka Tugas</a>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada tugas untuk mata kuliah ini.</p>
                    @endforelse
                </div>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">Belum ada jadwal mata kuliah yang disetujui.</div>
            @endforelse
        </div>
    @else
        <div class="space-y-4">
            <p class="text-sm text-slate-600">Kelola tugas perkuliahan per jadwal mata kuliah.</p>
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Mata Kuliah</th>
                            <th class="px-4 py-3">Kelas</th>
                            <th class="px-4 py-3">Dosen</th>
                            <th class="px-4 py-3">Semester</th>
                            <th class="px-4 py-3 text-center">Tugas</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($jadwal as $j)
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="font-medium text-slate-800">{{ $j->mataKuliah?->nama_mk }}</span><br>
                                    <span class="font-mono text-xs text-slate-500">{{ $j->kode_mk }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $j->kelas?->nama_kelas }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $j->dosen?->nama_lengkap }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500">{{ $j->semester?->nama_semester }}</td>
                                <td class="px-4 py-3 text-center">{{ $j->tugas_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('edlink.tugas.kelola', $j) }}" class="text-indigo-600 hover:underline">Kelola Tugas</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada jadwal.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
