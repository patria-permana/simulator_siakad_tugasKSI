@extends('layouts.app')

@section('title', 'Semester')

@section('content')
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-600">Kelola periode semester dan semester aktif.</p>
            @if(auth()->user()->hasAnyRole(['super_admin', 'admin_akademik']))
                <a href="{{ route('master.semester.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Tambah Semester</a>
            @endif
        </div>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kode Periode</th>
                        <th class="px-4 py-3">Nama Semester</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-center">Jadwal</th>
                        <th class="px-4 py-3 text-center">Kalender</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($semester as $s)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $s->kode_periode }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $s->nama_semester }}</td>
                            <td class="px-4 py-3">
                                @if($s->is_active)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-700">Aktif</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Tidak Aktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">{{ $s->jadwal_count }}</td>
                            <td class="px-4 py-3 text-center">{{ $s->kalender_count }}</td>
                            <td class="px-4 py-3 text-right">
                                @if(auth()->user()->hasAnyRole(['super_admin', 'admin_akademik']))
                                    @unless($s->is_active)
                                        <form method="POST" action="{{ route('master.semester.activate', $s) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-emerald-600 hover:underline">Aktifkan</button>
                                        </form>
                                    @endunless
                                    <a href="{{ route('master.semester.edit', $s) }}" class="ml-2 text-indigo-600 hover:underline">Ubah</a>
                                    @unless($s->is_active)
                                        <form method="POST" action="{{ route('master.semester.destroy', $s) }}" class="ml-2 inline" onsubmit="return confirm('Hapus semester ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                        </form>
                                    @endunless
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada semester.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
