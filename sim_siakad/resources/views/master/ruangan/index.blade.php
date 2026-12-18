@extends('layouts.app')

@section('title', 'Ruangan')

@section('content')
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-600">Data ruangan kelas dan kapasitasnya.</p>
            @if(auth()->user()->hasAnyRole(['super_admin', 'admin_akademik']))
                <a href="{{ route('master.ruangan.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Tambah Ruangan</a>
            @endif
        </div>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Nama Ruangan</th>
                        <th class="px-4 py-3">Gedung</th>
                        <th class="px-4 py-3 text-center">Kapasitas</th>
                        <th class="px-4 py-3 text-center">Jadwal</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($ruangan as $r)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $r->kode_ruang }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $r->nama_ruang }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $r->gedung ?? '-' }}</td>
                            <td class="px-4 py-3 text-center">{{ $r->kapasitas }}</td>
                            <td class="px-4 py-3 text-center">{{ $r->jadwal_count }}</td>
                            <td class="px-4 py-3 text-right">
                                @if(auth()->user()->hasAnyRole(['super_admin', 'admin_akademik']))
                                    <a href="{{ route('master.ruangan.edit', $r) }}" class="text-indigo-600 hover:underline">Ubah</a>
                                    <form method="POST" action="{{ route('master.ruangan.destroy', $r) }}" class="ml-2 inline" onsubmit="return confirm('Hapus ruangan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada data ruangan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
