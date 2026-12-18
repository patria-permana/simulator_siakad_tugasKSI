@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Selamat datang, {{ $user->namaTampilan() }}</h2>
                    <p class="text-sm text-slate-500">
                        @if($semester)
                            Semester aktif: <strong>{{ $semester->nama_semester }}</strong> ({{ $semester->kode_periode }})
                        @else
                            Belum ada semester aktif.
                        @endif
                    </p>
                </div>
                <div class="text-xs text-slate-400">SIAKAD &middot; {{ now()->translatedFormat('d F Y') }}</div>
            </div>
        </div>

        @if($user->mahasiswa)
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">KRS Semester Aktif</p>
                    <p class="mt-1 text-lg font-semibold text-slate-900">{{ $krsAktif?->status_acc?->value ?? 'Belum ada' }}</p>
                    @if($krsAktif)
                        <p class="mt-1 text-xs text-slate-500">{{ $krsAktif->kode_krs }} &middot; {{ $krsAktif->totalSks() }} SKS</p>
                    @endif
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">IPK Terakhir</p>
                    <p class="mt-1 text-lg font-semibold text-slate-900">{{ $khsTerakhir ? number_format($khsTerakhir->ipk, 2) : '-' }}</p>
                    <p class="mt-1 text-xs text-slate-500">IPS: {{ $khsTerakhir ? number_format($khsTerakhir->ips, 2) : '-' }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Tagihan Belum Bayar</p>
                    <p class="mt-1 text-lg font-semibold text-rose-600">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Status Mahasiswa</p>
                    <p class="mt-1 text-lg font-semibold text-slate-900">{{ $mahasiswa->status_mhs->value }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $mahasiswa->nim }} &middot; {{ $mahasiswa->prodi?->nama_prodi }}</p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h3 class="mb-3 text-sm font-semibold text-slate-900">Jadwal Kuliah Semester Aktif</h3>
                    @forelse($jadwalMahasiswa as $item)
                        <div class="flex items-start justify-between gap-3 border-b border-slate-100 py-2 text-sm last:border-0">
                            <div>
                                <p class="font-medium text-slate-800">{{ $item->mataKuliah?->nama_mk }}</p>
                                <p class="text-xs text-slate-500">{{ $item->dosen?->nama_lengkap }} &middot; {{ $item->ruangan?->nama_ruang }}</p>
                            </div>
                            <div class="text-right text-xs text-slate-500">
                                <p class="font-medium text-slate-700">{{ $item->hari->value }}</p>
                                <p>{{ substr($item->jam_mulai, 0, 5) }} - {{ substr($item->jam_selesai, 0, 5) }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada jadwal kuliah yang disetujui.</p>
                    @endforelse
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h3 class="mb-3 text-sm font-semibold text-slate-900">Pengumuman Terbaru</h3>
                    @forelse($pengumuman as $item)
                        <div class="border-b border-slate-100 py-2 text-sm last:border-0">
                            <p class="font-medium text-slate-800">{{ $item->judul }}</p>
                            <p class="line-clamp-2 text-xs text-slate-500">{{ $item->isi }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada pengumuman.</p>
                    @endforelse
                    <a href="{{ route('pengumuman.index') }}" class="mt-3 inline-block text-xs font-medium text-indigo-600 hover:underline">Lihat semua pengumuman</a>
                </div>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Mahasiswa</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($stats['mahasiswa']) }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Dosen</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($stats['dosen']) }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Program Studi</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($stats['prodi']) }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Mata Kuliah</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($stats['mata_kuliah']) }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Jadwal Semester</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($stats['jadwal']) }}</p>
                </div>
            </div>

            @if($dosen)
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h3 class="mb-3 text-sm font-semibold text-slate-900">Jadwal Mengajar Anda</h3>
                    @forelse($jadwalDosen as $item)
                        <div class="flex items-start justify-between gap-3 border-b border-slate-100 py-2 text-sm last:border-0">
                            <div>
                                <p class="font-medium text-slate-800">{{ $item->mataKuliah?->nama_mk }}</p>
                                <p class="text-xs text-slate-500">{{ $item->kelas?->nama_kelas }} &middot; {{ $item->ruangan?->nama_ruang }}</p>
                            </div>
                            <div class="text-right text-xs text-slate-500">
                                <p class="font-medium text-slate-700">{{ $item->hari->value }}</p>
                                <p>{{ substr($item->jam_mulai, 0, 5) }} - {{ substr($item->jam_selesai, 0, 5) }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada jadwal mengajar pada semester aktif.</p>
                    @endforelse
                </div>
            @endif

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Pengumuman Terbaru</h3>
                @forelse($pengumuman as $item)
                    <div class="border-b border-slate-100 py-2 text-sm last:border-0">
                        <p class="font-medium text-slate-800">{{ $item->judul }}</p>
                        <p class="line-clamp-2 text-xs text-slate-500">{{ $item->isi }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada pengumuman.</p>
                @endforelse
                <a href="{{ route('pengumuman.index') }}" class="mt-3 inline-block text-xs font-medium text-indigo-600 hover:underline">Lihat semua pengumuman</a>
            </div>
        @endif
    </div>
@endsection
