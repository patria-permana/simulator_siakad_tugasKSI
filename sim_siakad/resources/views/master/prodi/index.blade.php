@extends('layouts.app')

@section('title', 'Program Studi')

@section('content')
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-600">Daftar program studi di lingkungan kampus.</p>
            @if(auth()->user()->hasAnyRole(['super_admin', 'admin_akademik']))
                <a href="{{ route('master.prodi.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Tambah Prodi</a>
            @endif
        </div>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Nama Prodi</th>
                        <th class="px-4 py-3">Jenjang</th>
                        <th class="px-4 py-3">Kaprodi</th>
                        <th class="px-4 py-3 text-center">Mahasiswa</th>
                        <th class="px-4 py-3 text-center">Dosen</th>
                        <th class="px-4 py-3 text-center">MK</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($prodi as $p)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $p->kode_prodi }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $p->nama_prodi }}</td>
                            <td class="px-4 py-3">{{ $p->jenjang->value }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $p->kaprodi?->nama_lengkap ?? '-' }}</td>
                            <td class="px-4 py-3 text-center">{{ $p->mahasiswa_count }}</td>
                            <td class="px-4 py-3 text-center">{{ $p->dosen_count }}</td>
                            <td class="px-4 py-3 text-center">{{ $p->mata_kuliah_count }}</td>
                            <td class="px-4 py-3 text-right">
                                @if(auth()->user()->hasAnyRole(['super_admin', 'admin_akademik']))
                                    <a href="{{ route('master.prodi.edit', $p) }}" class="text-indigo-600 hover:underline">Ubah</a>
                                    <form method="POST" action="{{ route('master.prodi.destroy', $p) }}" class="ml-2 inline" onsubmit="return confirm('Hapus prodi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Belum ada data prodi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
