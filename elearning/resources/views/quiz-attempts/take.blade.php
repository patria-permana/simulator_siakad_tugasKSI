@extends('layouts.app')

@section('title', 'Mengerjakan: '.$quiz->judul)

@section('content')
    <div class="mx-auto max-w-3xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-5">
            <div>
                <h2 class="text-base font-semibold text-slate-900">{{ $quiz->judul }}</h2>
                <p class="text-sm text-slate-600">{{ $quiz->course?->nama_mk }} &middot; {{ $quiz->questions->count() }} soal</p>
            </div>
            <div class="text-right">
                <p class="text-xs text-slate-500">Sisa Waktu</p>
                <p id="timer" class="font-mono text-2xl font-bold text-rose-600">--:--</p>
            </div>
        </div>

        <form method="POST" action="{{ route('quiz-attempts.submit', $attempt) }}" id="selesai-form" class="space-y-4">
            @csrf
            @foreach($quiz->questions as $index => $question)
                @php $jwb = $jawaban->get($question->id); @endphp
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <p class="mb-1 text-xs font-medium text-slate-500">
                        Soal {{ $index + 1 }} &middot; {{ $question->tipe->value }} &middot;
                        Bobot {{ rtrim(rtrim(number_format($question->bobot, 2, '.', ''), '0'), '.') }}
                    </p>
                    <p class="mb-3 whitespace-pre-line text-sm font-medium text-slate-900">{{ $question->pertanyaan }}</p>

                    @if($question->tipe === \App\Enums\TipeSoal::PilihanGanda)
                        <div class="space-y-2">
                            @foreach($question->options as $opsi)
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50">
                                    <input type="radio" name="jawaban[{{ $question->id }}][option_id]" value="{{ $opsi->id }}"
                                           @checked($jwb && (int) $jwb->option_id === (int) $opsi->id)>
                                    <span class="font-semibold text-slate-600">{{ $opsi->label }}.</span>
                                    <span>{{ $opsi->teks }}</span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <textarea name="jawaban[{{ $question->id }}][jawaban_essay]" rows="5" placeholder="Tulis jawaban Anda..."
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $jwb?->jawaban_essay }}</textarea>
                    @endif
                </div>
            @endforeach

            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                <p class="mb-3 text-sm text-amber-900">Pastikan semua jawaban telah diisi sebelum menyelesaikan kuis. Setelah selesai, jawaban tidak dapat diubah.</p>
                <button type="submit" onclick="return confirm('Selesaikan kuis sekarang?')"
                        class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Selesaikan Kuis</button>
            </div>
        </form>
    </div>

    <script>
    (function () {
        const batas = new Date(@json($batasWaktu?->toIso8601String()));
        const el = document.getElementById('timer');
        const form = document.getElementById('selesai-form');
        let submitted = false;

        function tick() {
            const sisa = Math.max(0, Math.floor((batas.getTime() - Date.now()) / 1000));
            const menit = String(Math.floor(sisa / 60)).padStart(2, '0');
            const detik = String(sisa % 60).padStart(2, '0');
            el.textContent = menit + ':' + detik;
            if (sisa <= 0 && !submitted) {
                submitted = true;
                form.submit();
            }
        }
        tick();
        setInterval(tick, 1000);
    })();
    </script>
@endsection
