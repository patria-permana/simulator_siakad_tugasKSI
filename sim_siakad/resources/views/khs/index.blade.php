@extends('layouts.app')

@section('title', 'Kartu Hasil Studi (KHS)')

@section('content')
    @if($mode === 'mahasiswa')
        <div class="space-y-5">
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">IPK Terakhir</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ $ipkTerakhir !== null ? number_format($ipkTerakhir, 2) : '-' }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Semester</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ $khs->count() }}</p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Semester</th>
                            <th class="px-4 py-3">Kode KRS</th>
                            <th class="px-4 py-3 text-center">Total SKS</th>
                            <th class="px-4 py-3 text-center">IPS</th>
                            <th class="px-4 py-3 text-center">IPK</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($khs as $item)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ $item->semester?->nama_semester }}</td>
                                <td class="px-4 py-3 font-mono text-xs">{{ $item->kode_krs }}</td>
                                <td class="px-4 py-3 text-center">{{ $item->total_sks }}</td>
                                <td class="px-4 py-3 text-center">{{ number_format($item->ips, 2) }}</td>
                                <td class="px-4 py-3 text-center font-semibold">{{ number_format($item->ipk, 2) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('akademik.khs.show', $item) }}" class="text-indigo-600 hover:underline">Lihat KHS</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada KHS. Nilai akan tampil setelah dirilis dosen/admin.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">NIM</th>
                        <th class="px-4 py-3">Mahasiswa</th>
                        <th class="px-4 py-3">Prodi</th>
                        <th class="px-4 py-3">Semester</th>
                        <th class="px-4 py-3 text-center">Total SKS</th>
                        <th class="px-4 py-3 text-center">IPS</th>
                        <th class="px-4 py-3 text-center">IPK</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($khs as $item)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $item->nim }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $item->mahasiswa?->nama }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $item->mahasiswa?->prodi?->nama_prodi }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $item->semester?->nama_semester }}</td>
                            <td class="px-4 py-3 text-center">{{ $item->total_sks }}</td>
                            <td class="px-4 py-3 text-center">{{ number_format($item->ips, 2) }}</td>
                            <td class="px-4 py-3 text-center font-semibold">{{ number_format($item->ipk, 2) }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('akademik.khs.show', $item) }}" class="text-indigo-600 hover:underline">Lihat KHS</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Belum ada data KHS.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $khs->links() }}
    @endif
@endsection
