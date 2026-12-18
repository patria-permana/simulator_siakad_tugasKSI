@extends('layouts.app')

@section('title', 'Kelas')

@section('content')
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-600">Kelas mahasiswa per program studi dan angkatan.</p>
            <a href="{{ route('master.kelas.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Tambah Kelas</a>
        </div>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kode Kelas</th>
                        <th class="px-4 py-3">Nama Kelas</th>
                        <th class="px-4 py-3">Prodi</th>
                        <th class="px-4 py-3 text-center">Angkatan</th>
                        <th class="px-4 py-3 text-center">Mahasiswa</th>
                        <th class="px-4 py-3 text-center">Jadwal</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($kelas as $k)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $k->kode_kls }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $k->nama_kelas }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $k->prodi?->nama_prodi }}</td>
                            <td class="px-4 py-3 text-center">{{ $k->angkatan }}</td>
                            <td class="px-4 py-3 text-center">{{ $k->mahasiswa_count }}</td>
                            <td class="px-4 py-3 text-center">{{ $k->jadwal_count }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('master.kelas.edit', $k) }}" class="text-indigo-600 hover:underline">Ubah</a>
                                <form method="POST" action="{{ route('master.kelas.destroy', $k) }}" class="ml-2 inline" onsubmit="return confirm('Hapus kelas ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada data kelas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
