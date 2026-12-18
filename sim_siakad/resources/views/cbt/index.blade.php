@extends('layouts.app')

@section('title', 'Ujian CBT')

@section('content')
    @if($mode === 'mahasiswa')
        <div class="space-y-4">
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Mata Kuliah</th>
                            <th class="px-4 py-3">Ujian</th>
                            <th class="px-4 py-3">Jenis</th>
                            <th class="px-4 py-3">Waktu Mulai</th>
                            <th class="px-4 py-3 text-center">Durasi</th>
                            <th class="px-4 py-3 text-center">Soal</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($ujian as $u)
                            @php $h = $hasil->get($u->id_ujian); @endphp
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="font-medium text-slate-800">{{ $u->jadwal?->mataKuliah?->nama_mk }}</span><br>
                                    <span class="text-xs text-slate-500">{{ $u->jadwal?->dosen?->nama_lengkap }}</span>
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ $u->judul_ujian }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $u->jenis->value }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $u->waktu_mulai->format('d-m-Y H:i') }}</td>
                                <td class="px-4 py-3 text-center">{{ $u->durasi_menit }} menit</td>
                                <td class="px-4 py-3 text-center">{{ $u->soal_count }}</td>
                                <td class="px-4 py-3">
                                    @if($h)
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $h->status->value }}</span>
                                        @if($h->skor !== null)
                                            <span class="ml-1 text-xs font-semibold text-slate-800">Nilai: {{ number_format($h->skor, 2) }}</span>
                                        @endif
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500">Belum dikerjakan</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if($h)
                                        <a href="{{ route('cbt.hasil.show', $h) }}" class="text-indigo-600 hover:underline">
                                            {{ $h->status === \App\Enums\StatusUjianCbt::SedangDikerjakan ? 'Lanjutkan' : 'Lihat Hasil' }}
                                        </a>
                                    @endif
                                    @if(! $h || $h->status === \App\Enums\StatusUjianCbt::BelumMulai)
                                        <form method="POST" action="{{ route('cbt.kerjakan', $u) }}" class="ml-2 inline">
                                            @csrf
                                            <button type="submit" class="text-emerald-600 hover:underline">Mulai Ujian</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Belum ada ujian CBT untuk mata kuliah Anda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="space-y-4">
            <p class="text-sm text-slate-600">Kelola ujian CBT (kuis, UTS, UAS) per jadwal mata kuliah.</p>
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Mata Kuliah</th>
                            <th class="px-4 py-3">Kelas</th>
                            <th class="px-4 py-3">Dosen</th>
                            <th class="px-4 py-3">Semester</th>
                            <th class="px-4 py-3 text-center">Ujian</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($jadwal as $j)
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="font-medium text-slate-800">{{ $j->mataKuliah?->nama_mk }}</span><br>
                                    <span class="font-mono text-xs text-slate-500">{{ $j->kode_mk }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $j->kelas?->nama_kelas }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $j->dosen?->nama_lengkap }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500">{{ $j->semester?->nama_semester }}</td>
                                <td class="px-4 py-3 text-center">{{ $j->ujian_cbt_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('cbt.kelola', $j) }}" class="text-indigo-600 hover:underline">Kelola Ujian</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada jadwal.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
