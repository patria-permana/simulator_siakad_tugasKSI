@extends('layouts.app')

@section('title', 'Kalender Akademik')

@section('content')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('akademik.kalender.index') }}" class="flex gap-2">
                <select name="semester" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Semester</option>
                    @foreach($semester as $s)
                        <option value="{{ $s->id_semester }}" @selected((string) $semesterId === (string) $s->id_semester)>{{ $s->nama_semester }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Filter</button>
            </form>
            @if(auth()->user()->hasAnyRole(['super_admin', 'admin_akademik']))
                <a href="{{ route('akademik.kalender.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Tambah Kegiatan</a>
            @endif
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Semester</th>
                        <th class="px-4 py-3">Kegiatan</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Mulai</th>
                        <th class="px-4 py-3">Selesai</th>
                        <th class="px-4 py-3">Status</th>
                        @if(auth()->user()->hasAnyRole(['super_admin', 'admin_akademik']))
                            <th class="px-4 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($kalender as $k)
                        @php
                            $berlangsung = $k->tanggal_mulai->lte(now()) && $k->tanggal_selesai->gte(now());
                        @endphp
                        <tr>
                            <td class="px-4 py-3 text-slate-600">{{ $k->semester?->nama_semester }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $k->nama_kegiatan }}</td>
                            <td class="px-4 py-3"><span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $k->jenis_kegiatan->label() }}</span></td>
                            <td class="px-4 py-3 text-slate-600">{{ $k->tanggal_mulai->format('d-m-Y H:i') }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $k->tanggal_selesai->format('d-m-Y H:i') }}</td>
                            <td class="px-4 py-3">
                                @if($berlangsung)
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Berlangsung</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500">Tidak Aktif</span>
                                @endif
                            </td>
                            @if(auth()->user()->hasAnyRole(['super_admin', 'admin_akademik']))
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('akademik.kalender.edit', $k) }}" class="text-indigo-600 hover:underline">Ubah</a>
                                    <form method="POST" action="{{ route('akademik.kalender.destroy', $k) }}" class="ml-2 inline" onsubmit="return confirm('Hapus kegiatan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada kegiatan kalender akademik.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
