@extends('layouts.app')

@section('title', 'Statistik Kampus')

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Ringkasan Kampus</h2>
            <p class="text-sm text-slate-500">Semester aktif: {{ $semester?->nama_semester ?? 'Belum ada' }}</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Mahasiswa</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($statistik['total_mahasiswa']) }}</p>
                <p class="text-xs text-slate-500">Aktif: {{ number_format($statistik['mahasiswa_aktif']) }} &middot; Lulus: {{ number_format($statistik['lulusan']) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Dosen & Prodi</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($statistik['total_dosen']) }}</p>
                <p class="text-xs text-slate-500">{{ $statistik['total_prodi'] }} prodi &middot; {{ $statistik['total_mata_kuliah'] }} mata kuliah</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Rata-rata IPK</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($statistik['rata_ipk'], 2) }}</p>
                <p class="text-xs text-slate-500">Tertinggi: {{ number_format($statistik['ipk_tertinggi'], 2) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">KRS Menunggu / Tagihan</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($statistik['krs_menunggu']) }}</p>
                <p class="text-xs text-slate-500">Belum bayar: Rp {{ number_format($statistik['tagihan_belum_bayar'], 0, ',', '.') }} dari Rp {{ number_format($statistik['total_tagihan'], 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Mahasiswa per Program Studi</h3>
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="py-2">Prodi</th>
                            <th class="py-2 text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($mahasiswaPerProdi as $p)
                            <tr>
                                <td class="py-2 text-slate-700">{{ $p->nama_prodi }}</td>
                                <td class="py-2 text-right font-medium text-slate-900">{{ number_format($p->total_mahasiswa) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="py-3 text-slate-500">Belum ada data prodi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="space-y-6">
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h3 class="mb-3 text-sm font-semibold text-slate-900">Mahasiswa per Status</h3>
                    <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                        @foreach($mahasiswaPerStatus as $status => $jumlah)
                            <div class="rounded-lg bg-slate-50 p-3 text-center">
                                <p class="text-xs text-slate-500">{{ $status }}</p>
                                <p class="text-lg font-bold text-slate-900">{{ number_format($jumlah) }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h3 class="mb-3 text-sm font-semibold text-slate-900">Mahasiswa per Angkatan</h3>
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="py-2">Angkatan</th>
                                <th class="py-2 text-right">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($mahasiswaPerAngkatan as $row)
                                <tr>
                                    <td class="py-2 text-slate-700">{{ $row->angkatan }}</td>
                                    <td class="py-2 text-right font-medium text-slate-900">{{ number_format($row->jumlah) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="py-3 text-slate-500">Belum ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 text-sm font-semibold text-slate-900">10 IPK Terbaik</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-3 py-2">NIM</th>
                            <th class="px-3 py-2">Mahasiswa</th>
                            <th class="px-3 py-2">Prodi</th>
                            <th class="px-3 py-2">Semester</th>
                            <th class="px-3 py-2 text-center">IPS</th>
                            <th class="px-3 py-2 text-center">IPK</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($khsTerbaik as $k)
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">{{ $k->nim }}</td>
                                <td class="px-3 py-2 text-slate-800">{{ $k->mahasiswa?->nama }}</td>
                                <td class="px-3 py-2 text-slate-600">{{ $k->mahasiswa?->prodi?->nama_prodi }}</td>
                                <td class="px-3 py-2 text-slate-600">{{ $k->semester?->nama_semester }}</td>
                                <td class="px-3 py-2 text-center">{{ number_format($k->ips, 2) }}</td>
                                <td class="px-3 py-2 text-center font-semibold">{{ number_format($k->ipk, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-4 text-center text-slate-500">Belum ada data KHS.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
