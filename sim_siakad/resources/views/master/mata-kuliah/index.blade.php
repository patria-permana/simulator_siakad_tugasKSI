@extends('layouts.app')

@section('title', 'Mata Kuliah')

@section('content')
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-600">Daftar mata kuliah beserta SKS dan semester kurikulum.</p>
            <a href="{{ route('master.mata-kuliah.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Tambah Mata Kuliah</a>
        </div>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kode MK</th>
                        <th class="px-4 py-3">Nama Mata Kuliah</th>
                        <th class="px-4 py-3">Prodi</th>
                        <th class="px-4 py-3 text-center">SKS</th>
                        <th class="px-4 py-3 text-center">Semester</th>
                        <th class="px-4 py-3 text-center">Jadwal</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($mataKuliah as $mk)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $mk->kode_mk }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $mk->nama_mk }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $mk->prodi?->nama_prodi }}</td>
                            <td class="px-4 py-3 text-center">{{ $mk->sks }}</td>
                            <td class="px-4 py-3 text-center">{{ $mk->semester_kurikulum }}</td>
                            <td class="px-4 py-3 text-center">{{ $mk->jadwal_count }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('master.mata-kuliah.edit', $mk) }}" class="text-indigo-600 hover:underline">Ubah</a>
                                <form method="POST" action="{{ route('master.mata-kuliah.destroy', $mk) }}" class="ml-2 inline" onsubmit="return confirm('Hapus mata kuliah ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada data mata kuliah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
