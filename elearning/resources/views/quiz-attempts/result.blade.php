@extends('layouts.app')

@section('title', 'Hasil Kuis - '.$quiz->judul)

@section('content')
    <div class="mx-auto max-w-3xl space-y-5">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">{{ $quiz->judul }}</h2>
                    <p class="text-sm text-slate-600">
                        {{ $quiz->course?->nama_mk }}
                        @if($attempt->user && ! $pemilik)
                            &middot; {{ $attempt->user->namaTampilan() }} ({{ $attempt->user->nim ?? '-' }})
                        @endif
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Status: {{ $attempt->status->value }}
                        &middot; Mulai: {{ $attempt->dimulai_at?->format('d-m-Y H:i') ?? '-' }}
                        &middot; Selesai: {{ $attempt->selesai_at?->format('d-m-Y H:i') ?? '-' }}
                    </p>
                </div>
                <div class="rounded-lg bg-slate-50 px-5 py-3 text-center">
                    <p class="text-xs text-slate-500">Skor Akhir</p>
                    <p class="text-2xl font-bold text-slate-900">{{ $attempt->skor !== null ? number_format($attempt->skor, 2) : '-' }}</p>
                    @if($nilaiHuruf)
                        <p class="text-xs font-semibold text-indigo-600">Nilai {{ $nilaiHuruf }}</p>
                    @endif
                </div>
            </div>
            @if($attempt->status === \App\Enums\StatusPengerjaanKuis::Selesai && $attempt->skor === null)
                <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                    Skor akhir belum tersedia karena masih ada jawaban essay yang menunggu penilaian dosen.
                </p>
            @endif
        </div>

        <div class="space-y-3">
            @foreach($quiz->questions as $index => $question)
                @php
                    $jwb = $jawaban->get($question->id);
                @endphp
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <p class="mb-1 text-xs font-medium text-slate-500">
                        Soal {{ $index + 1 }} &middot; {{ $question->tipe->value }} &middot;
                        Bobot {{ rtrim(rtrim(number_format($question->bobot, 2, '.', ''), '0'), '.') }}
                    </p>
                    <p class="mb-3 whitespace-pre-line text-sm font-medium text-slate-900">{{ $question->pertanyaan }}</p>

                    @if($question->tipe === \App\Enums\TipeSoal::PilihanGanda)
                        <ul class="mb-2 space-y-1 text-sm text-slate-600">
                            @foreach($question->options as $opsi)
                                <li class="{{ $jwb && (int) $jwb->option_id === (int) $opsi->id ? 'font-semibold text-slate-900' : '' }}">
                                    {{ $opsi->label }}. {{ $opsi->teks }}
                                    @if($opsi->is_benar)
                                        <span class="ml-1 text-xs text-emerald-600">(jawaban benar)</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        @if($jwb)
                            <p class="text-xs {{ $jwb->is_benar ? 'text-emerald-700' : 'text-rose-700' }}">
                                Jawaban Anda: {{ $jwb->is_benar ? 'Benar' : 'Salah' }}
                                (skor {{ rtrim(rtrim(number_format((float) ($jwb->skor ?? 0), 2, '.', ''), '0'), '.') }})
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
                            Skor:
                            {{ $jwb?->skor !== null ? rtrim(rtrim(number_format((float) $jwb->skor, 2, '.', ''), '0'), '.') : 'Belum dinilai' }}
                            / {{ rtrim(rtrim(number_format($question->bobot, 2, '.', ''), '0'), '.') }}
                        </p>
                        @if($bisaMenilai && $jwb)
                            <form method="POST" action="{{ route('quiz-attempts.grade-answer', [$attempt, $jwb]) }}" class="mt-2 flex flex-wrap items-center gap-2">
                                @csrf
                                <input type="number" name="skor" step="0.01" min="0" max="{{ $question->bobot }}" value="{{ $jwb->skor }}" required
                                       class="w-28 rounded-lg border border-slate-300 px-2 py-1 text-sm">
                                <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Simpan Skor Essay</button>
                            </form>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>

        @if($bisaMenilai)
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <h3 class="mb-2 text-sm font-semibold text-slate-900">Penilaian Manual Skor Akhir</h3>
                <p class="mb-3 text-xs text-slate-500">Skor akhir 0-100 akan menandai kuis sebagai Dinilai dan menggantikan perhitungan otomatis.</p>
                <form method="POST" action="{{ route('quiz-attempts.manual-grade', $attempt) }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="number" name="skor" step="0.01" min="0" max="100" value="{{ $attempt->skor }}" required
                           class="w-28 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Skor Akhir</button>
                </form>
            </div>
        @endif

        <a href="{{ route('quizzes.show', $quiz) }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali ke kuis</a>
    </div>
@endsection
