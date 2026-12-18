@extends('layouts.app')

@section('title', 'Portal Orang Tua')

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Portal Orang Tua</h2>
            <p class="text-sm text-slate-500">Pantau perkembangan akademik anak Anda. Semester aktif: {{ $semester?->nama_semester ?? 'Belum ada' }}</p>
        </div>

        @forelse($ringkasan as $item)
            @php $mhs = $item['mahasiswa']; @endphp
            <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">{{ $mhs->nama }}</h3>
                        <p class="text-sm text-slate-600">
                            {{ $mhs->nim }} &middot; {{ $mhs->prodi?->nama_prodi }} &middot; {{ $mhs->kelas?->nama_kelas ?? 'Tanpa kelas' }} &middot; Angkatan {{ $mhs->angkatan }}
                        </p>
                        <p class="text-xs text-slate-500">Status: {{ $mhs->status_mhs->value }}</p>
                    </div>
                    <div class="flex flex-wrap gap-3 text-center">
                        <div class="rounded-lg bg-slate-50 px-4 py-2">
                            <p class="text-xs text-slate-500">IPK Terakhir</p>
                            <p class="text-xl font-bold text-slate-900">{{ $item['ipk_terakhir'] !== null ? number_format($item['ipk_terakhir'], 2) : '-' }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 px-4 py-2">
                            <p class="text-xs text-slate-500">IPS Terakhir</p>
                            <p class="text-xl font-bold text-slate-900">{{ $item['ips_terakhir'] !== null ? number_format($item['ips_terakhir'], 2) : '-' }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 px-4 py-2">
                            <p class="text-xs text-slate-500">Tagihan Belum Bayar</p>
                            <p class="text-xl font-bold text-rose-600">Rp {{ number_format($item['tagihan_belum_bayar'], 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>

                <div class="grid gap-4 lg:grid-cols-2">
                    <div>
                        <h4 class="mb-2 text-sm font-semibold text-slate-900">KRS Semester Aktif</h4>
                        @if($item['krs_aktif'])
                            <p class="mb-2 text-xs text-slate-500">
                                {{ $item['krs_aktif']->kode_krs }} &middot; Status: {{ $item['krs_aktif']->status_acc->value }} &middot; {{ $item['krs_aktif']->totalSks() }} SKS
                            </p>
                            <ul class="space-y-1 text-sm text-slate-700">
                                @foreach($item['krs_aktif']->detail as $detail)
                                    <li>{{ $detail->jadwal?->mataKuliah?->nama_mk }} ({{ $detail->jadwal?->mataKuliah?->sks }} SKS)</li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-sm text-slate-500">Belum ada KRS pada semester aktif.</p>
                        @endif

                        <h4 class="mb-2 mt-4 text-sm font-semibold text-slate-900">Rekap Presensi</h4>
                        <div class="flex flex-wrap gap-2 text-xs">
                            @foreach(['Hadir', 'Izin', 'Sakit', 'Alfa'] as $status)
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-700">{{ $status }}: {{ $item['presensi'][$status] ?? 0 }}</span>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <h4 class="mb-2 text-sm font-semibold text-slate-900">Riwayat KHS</h4>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-2 py-2">Semester</th>
                                        <th class="px-2 py-2 text-center">SKS</th>
                                        <th class="px-2 py-2 text-center">IPS</th>
                                        <th class="px-2 py-2 text-center">IPK</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse($item['khs'] as $k)
                                        <tr>
                                            <td class="px-2 py-2 text-slate-700">{{ $k->semester?->nama_semester }}</td>
                                            <td class="px-2 py-2 text-center">{{ $k->total_sks }}</td>
                                            <td class="px-2 py-2 text-center">{{ number_format($k->ips, 2) }}</td>
                                            <td class="px-2 py-2 text-center font-semibold">{{ number_format($k->ipk, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="px-2 py-3 text-center text-slate-500">Belum ada KHS.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">
                Belum ada mahasiswa yang ditautkan ke akun Anda. Hubungi admin akademik untuk menautkan akun orang tua dengan mahasiswa.
            </div>
        @endforelse
    </div>
@endsection
