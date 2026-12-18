@extends('layouts.app')

@section('title', 'Detail KRS')

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">{{ $krs->kode_krs }}</h2>
                    <p class="text-sm text-slate-600">
                        {{ $krs->mahasiswa?->nama }} ({{ $krs->nim }}) &middot; {{ $krs->mahasiswa?->prodi?->nama_prodi }}
                    </p>
                    <p class="text-xs text-slate-500">
                        {{ $krs->semester?->nama_semester }} &middot; Pengisian {{ $krs->tanggal_pengisian?->format('d-m-Y') }} &middot;
                        PA: {{ $krs->pa?->nama_lengkap ?? '-' }} &middot; Total {{ $krs->totalSks() }} SKS
                    </p>
                    <p class="mt-2">
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">Status: {{ $krs->status_acc->value }}</span>
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if($isOwner && $krs->status_acc === \App\Enums\StatusAccKrs::Draft)
                        <form method="POST" action="{{ route('akademik.krs.submit', $krs) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Ajukan KRS</button>
                        </form>
                    @endif
                    @if($isOwner && $krs->status_acc === \App\Enums\StatusAccKrs::Ditolak)
                        <form method="POST" action="{{ route('akademik.krs.revise', $krs) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Revisi KRS</button>
                        </form>
                    @endif
                    @can('setujui', $krs)
                        @if($krs->status_acc === \App\Enums\StatusAccKrs::Diajukan)
                            <form method="POST" action="{{ route('akademik.krs.approve', $krs) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Setujui</button>
                            </form>
                        @endif
                    @endcan
                    @can('tolak', $krs)
                        @if($krs->status_acc === \App\Enums\StatusAccKrs::Diajukan)
                            <form method="POST" action="{{ route('akademik.krs.reject', $krs) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Tolak</button>
                            </form>
                        @endif
                    @endcan
                </div>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kode MK</th>
                        <th class="px-4 py-3">Mata Kuliah</th>
                        <th class="px-4 py-3 text-center">SKS</th>
                        <th class="px-4 py-3">Dosen</th>
                        <th class="px-4 py-3">Jadwal</th>
                        <th class="px-4 py-3">Status Ambil</th>
                        <th class="px-4 py-3 text-center">Nilai</th>
                        @if($isOwner && $krs->status_acc === \App\Enums\StatusAccKrs::Draft)
                            <th class="px-4 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($krs->detail as $detail)
                        @php
                            $nilai = $detail->nilai;
                            $tampilkanNilai = $nilai && $nilai->is_released;
                        @endphp
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $detail->jadwal?->kode_mk }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $detail->jadwal?->mataKuliah?->nama_mk }}</td>
                            <td class="px-4 py-3 text-center">{{ $detail->jadwal?->mataKuliah?->sks }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $detail->jadwal?->dosen?->nama_lengkap }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ $detail->jadwal?->hari?->value }} {{ substr($detail->jadwal?->jam_mulai ?? '', 0, 5) }}-{{ substr($detail->jadwal?->jam_selesai ?? '', 0, 5) }}
                                <br>{{ $detail->jadwal?->ruangan?->nama_ruang }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $detail->status_ambil->value }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($tampilkanNilai)
                                    <span class="font-semibold text-slate-800">{{ $nilai->nilai_huruf }}</span>
                                    <span class="text-xs text-slate-500">({{ number_format($nilai->nilai_akhir, 2) }})</span>
                                @else
                                    <span class="text-xs text-slate-400">{{ $isOwner ? 'Belum dirilis' : '-' }}</span>
                                @endif
                            </td>
                            @if($isOwner && $krs->status_acc === \App\Enums\StatusAccKrs::Draft)
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('akademik.krs.detail.destroy', [$krs, $detail]) }}" onsubmit="return confirm('Hapus mata kuliah ini dari KRS?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Belum ada mata kuliah pada KRS ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($isOwner && $krs->status_acc === \App\Enums\StatusAccKrs::Draft)
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Tambah Mata Kuliah</h3>
                @if($jadwalTersedia->isNotEmpty())
                    <form method="POST" action="{{ route('akademik.krs.detail.store', $krs) }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <div class="min-w-[280px] flex-1">
                            <label class="mb-1 block text-xs font-medium text-slate-600">Pilih Jadwal Kuliah</label>
                            <select name="id_jdwl" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">Pilih jadwal...</option>
                                @foreach($jadwalTersedia as $j)
                                    <option value="{{ $j->id_jdwl }}">
                                        {{ $j->kode_mk }} - {{ $j->mataKuliah?->nama_mk }} ({{ $j->mataKuliah?->sks }} SKS) &middot; {{ $j->hari->value }} {{ substr($j->jam_mulai, 0, 5) }}-{{ substr($j->jam_selesai, 0, 5) }} &middot; {{ $j->dosen?->nama_lengkap }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tambah</button>
                    </form>
                @else
                    <p class="text-sm text-slate-500">Tidak ada jadwal kuliah tersedia untuk prodi Anda pada semester ini.</p>
                @endif
            </div>
        @endif

        <a href="{{ route('akademik.krs.index') }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali ke daftar KRS</a>
    </div>
@endsection
