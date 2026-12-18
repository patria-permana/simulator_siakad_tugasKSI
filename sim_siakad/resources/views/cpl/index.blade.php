@extends('layouts.app')

@section('title', 'Capaian Pembelajaran Lulusan (CPL)')

@section('content')
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-600">CPL per program studi yang disusun oleh kaprodi.</p>
            @if($bisaKelola)
                <a href="{{ route('akademik.cpl.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Tambah CPL</a>
            @endif
        </div>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Prodi</th>
                        <th class="px-4 py-3">Kode CPL</th>
                        <th class="px-4 py-3">Deskripsi</th>
                        <th class="px-4 py-3">Kategori</th>
                        @if($bisaKelola)
                            <th class="px-4 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($cpl as $item)
                        <tr>
                            <td class="px-4 py-3 text-slate-600">{{ $item->prodi?->nama_prodi }}</td>
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-800">{{ $item->kode_cpl }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $item->deskripsi }}</td>
                            <td class="px-4 py-3"><span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $item->kategori->value }}</span></td>
                            @if($bisaKelola)
                                <td class="px-4 py-3 text-right">
                                    @can('update', $item)
                                        <a href="{{ route('akademik.cpl.edit', $item) }}" class="text-indigo-600 hover:underline">Ubah</a>
                                    @endcan
                                    @can('delete', $item)
                                        <form method="POST" action="{{ route('akademik.cpl.destroy', $item) }}" class="ml-2 inline" onsubmit="return confirm('Hapus CPL ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                        </form>
                                    @endcan
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada data CPL.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
