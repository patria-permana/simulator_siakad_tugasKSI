@extends('layouts.app')

@section('title', $ujian->judul_ujian)

@section('content')
    <div class="max-w-2xl space-y-5">
        <div class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="text-base font-semibold text-slate-900">{{ $ujian->judul_ujian }}</h2>
            <p class="text-sm text-slate-600">{{ $ujian->jadwal?->mataKuliah?->nama_mk }} &middot; {{ $ujian->jadwal?->dosen?->nama_lengkap }}</p>
            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-slate-500">Jenis Ujian</dt>
                    <dd class="font-medium text-slate-800">{{ $ujian->jenis->value }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Durasi</dt>
                    <dd class="font-medium text-slate-800">{{ $ujian->durasi_menit }} menit</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Waktu Mulai</dt>
                    <dd class="font-medium text-slate-800">{{ $ujian->waktu_mulai->format('d-m-Y H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Jumlah Soal</dt>
                    <dd class="font-medium text-slate-800">{{ $ujian->soal->count() }} soal</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Batas Akhir</dt>
                    <dd class="font-medium text-slate-800">{{ $ujian->waktuBerakhir()->format('d-m-Y H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Status Anda</dt>
                    <dd class="font-medium text-slate-800">{{ $hasil?->status?->value ?? 'Belum Mulai' }}</dd>
                </div>
            </dl>

            <div class="mt-5">
                @if($hasil)
                    <a href="{{ route('cbt.hasil.show', $hasil) }}" class="inline-block rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                        {{ $hasil->status === \App\Enums\StatusUjianCbt::SedangDikerjakan ? 'Lanjutkan Mengerjakan' : 'Lihat Hasil' }}
                    </a>
                @elseif($ujian->soal->isEmpty())
                    <p class="text-sm text-slate-500">Ujian belum memiliki soal.</p>
                @else
                    <form method="POST" action="{{ route('cbt.kerjakan', $ujian) }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Mulai Mengerjakan</button>
                    </form>
                @endif
            </div>
        </div>

        <a href="{{ route('cbt.index') }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali ke daftar ujian</a>
    </div>
@endsection
