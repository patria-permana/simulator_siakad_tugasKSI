@extends('layouts.app')

@section('title', 'Materi EdLink')

@section('content')
    @if($mode === 'mahasiswa')
        <div class="space-y-5">
            @forelse($jadwal as $j)
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <div class="mb-3">
                        <h2 class="text-base font-semibold text-slate-900">{{ $j->mataKuliah?->nama_mk }}</h2>
                        <p class="text-xs text-slate-500">{{ $j->dosen?->nama_lengkap }} &middot; {{ $j->semester?->nama_semester }}</p>
                    </div>
                    @forelse($j->materi as $m)
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 py-2 text-sm last:border-0">
                            <div>
                                <p class="font-medium text-slate-800">Pertemuan {{ $m->pertemuan_ke }}: {{ $m->judul }}</p>
                                @if($m->deskripsi)
                                    <p class="text-xs text-slate-500">{{ $m->deskripsi }}</p>
                                @endif
                            </div>
                            @if($m->file_url)
                                <a href="{{ $m->file_url }}" target="_blank" rel="noopener" class="text-xs font-medium text-indigo-600 hover:underline">Unduh Materi</a>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada materi untuk mata kuliah ini.</p>
                    @endforelse
                </div>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">Belum ada jadwal mata kuliah yang disetujui.</div>
            @endforelse
        </div>
    @else
        <div class="space-y-4">
            <p class="text-sm text-slate-600">Kelola materi perkuliahan per jadwal mata kuliah.</p>
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Mata Kuliah</th>
                            <th class="px-4 py-3">Kelas</th>
                            <th class="px-4 py-3">Dosen</th>
                            <th class="px-4 py-3">Semester</th>
                            <th class="px-4 py-3 text-center">Materi</th>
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
                                <td class="px-4 py-3 text-center">{{ $j->materi_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('edlink.materi.kelola', $j) }}" class="text-indigo-600 hover:underline">Kelola Materi</a>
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
