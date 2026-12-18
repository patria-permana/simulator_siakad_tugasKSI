@extends('layouts.app')

@section('title', 'Hasil Ujian - '.$ujian->judul_ujian)

@section('content')
    @php
        $jawaban = $hasil->jawaban->keyBy('id_soal');
    @endphp
    <div class="mx-auto max-w-3xl space-y-5">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">{{ $ujian->judul_ujian }}</h2>
                    <p class="text-sm text-slate-600">{{ $ujian->jadwal?->mataKuliah?->nama_mk }}</p>
                    <p class="text-xs text-slate-500">
                        Status: {{ $hasil->status->value }}
                        &middot; Mulai: {{ $hasil->waktu_mulai_kerja?->format('d-m-Y H:i') ?? '-' }}
                        &middot; Selesai: {{ $hasil->waktu_selesai?->format('d-m-Y H:i') ?? '-' }}
                    </p>
                </div>
                <div class="rounded-lg bg-slate-50 px-5 py-3 text-center">
                    <p class="text-xs text-slate-500">Skor</p>
                    <p class="text-2xl font-bold text-slate-900">{{ $hasil->skor !== null ? number_format($hasil->skor, 2) : '-' }}</p>
                </div>
            </div>
        </div>

        <div class="space-y-3">
            @foreach($ujian->soal as $index => $soal)
                @php $jwb = $jawaban->get($soal->id_soal); @endphp
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <p class="mb-1 text-xs font-medium text-slate-500">Soal {{ $index + 1 }} &middot; {{ $soal->tipe->value }} &middot; Bobot {{ rtrim(rtrim(number_format($soal->bobot, 2, '.', ''), '0'), '.') }}</p>
                    <p class="mb-3 whitespace-pre-line text-sm font-medium text-slate-900">{{ $soal->pertanyaan }}</p>
                    @if($soal->tipe === \App\Enums\TipeSoalCbt::PilihanGanda)
                        <ul class="mb-2 space-y-1 text-sm text-slate-600">
                            @foreach($soal->opsi as $opsi)
                                <li class="{{ $jwb && (int) $jwb->id_opsi === (int) $opsi->id_opsi ? 'font-semibold text-slate-900' : '' }}">
                                    {{ $opsi->label }}. {{ $opsi->teks }}
                                    @if($opsi->is_benar) <span class="ml-1 text-xs text-emerald-600">(jawaban benar)</span> @endif
                                </li>
                            @endforeach
                        </ul>
                        @if($jwb)
                            <p class="text-xs {{ $jwb->is_benar ? 'text-emerald-700' : 'text-rose-700' }}">
                                Jawaban Anda: {{ $jwb->is_benar ? 'Benar' : 'Salah' }} (skor {{ rtrim(rtrim(number_format((float) $jwb->skor, 2, '.', ''), '0'), '.') }})
                            </p>
                        @else
                            <p class="text-xs text-slate-500">Tidak dijawab.</p>
                        @endif
                    @else
                        <div class="rounded-lg bg-slate-50 p-3 text-sm text-slate-700">
                            <p class="mb-1 text-xs font-semibold text-slate-500">Jawaban Anda:</p>
                            <p class="whitespace-pre-line">{{ $jwb?->jawaban_essay ?: 'Tidak dijawab.' }}</p>
                        </div>
                        <p class="mt-2 text-xs text-slate-600">
                            Skor: {{ $jwb?->skor !== null ? rtrim(rtrim(number_format((float) $jwb->skor, 2, '.', ''), '0'), '.') : 'Belum dinilai' }}
                        </p>
                    @endif
                </div>
            @endforeach
        </div>

        <a href="{{ route('cbt.index') }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali ke daftar ujian</a>
    </div>
@endsection
