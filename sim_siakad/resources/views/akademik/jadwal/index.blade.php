@extends('layouts.app')

@section('title', 'Jadwal Kuliah')

@section('content')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('akademik.jadwal.index') }}" class="flex gap-2">
                <select name="semester" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Semester</option>
                    @foreach($semester as $s)
                        <option value="{{ $s->id_semester }}" @selected((string) $semesterId === (string) $s->id_semester)>{{ $s->nama_semester }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Filter</button>
            </form>
            @if(auth()->user()->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi']))
                <a href="{{ route('akademik.jadwal.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Tambah Jadwal</a>
            @endif
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Hari / Jam</th>
                        <th class="px-4 py-3">Mata Kuliah</th>
                        <th class="px-4 py-3">Dosen</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Ruangan</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Semester</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($jadwal as $j)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="font-medium text-slate-800">{{ $j->hari->value }}</span><br>
                                <span class="text-xs text-slate-500">{{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-medium text-slate-800">{{ $j->mataKuliah?->nama_mk }}</span><br>
                                <span class="font-mono text-xs text-slate-500">{{ $j->kode_mk }} &middot; {{ $j->mataKuliah?->sks }} SKS</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $j->dosen?->nama_lengkap }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $j->kelas?->nama_kelas }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $j->ruangan?->nama_ruang }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $j->jenis->value }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $j->semester?->nama_semester }}</td>
                            <td class="px-4 py-3 text-right">
                                @can('update', $j)
                                    <a href="{{ route('akademik.jadwal.edit', $j) }}" class="text-indigo-600 hover:underline">Ubah</a>
                                @endcan
                                @can('delete', $j)
                                    <form method="POST" action="{{ route('akademik.jadwal.destroy', $j) }}" class="ml-2 inline" onsubmit="return confirm('Hapus jadwal ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Belum ada jadwal kuliah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
