@extends('layouts.app')

@section('title', 'Mengerjakan: '.$ujian->judul_ujian)

@section('content')
    <div class="mx-auto max-w-3xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-5">
            <div>
                <h2 class="text-base font-semibold text-slate-900">{{ $ujian->judul_ujian }}</h2>
                <p class="text-sm text-slate-600">{{ $ujian->jadwal?->mataKuliah?->nama_mk }} &middot; {{ $ujian->soal->count() }} soal</p>
            </div>
            <div class="text-right">
                <p class="text-xs text-slate-500">Sisa Waktu</p>
                <p id="timer" class="font-mono text-2xl font-bold text-rose-600">--:--</p>
            </div>
        </div>

        <form method="POST" action="{{ route('cbt.hasil.selesai', $hasil) }}" id="selesai-form" class="space-y-4">
            @csrf
            @foreach($ujian->soal as $index => $soal)
                @php $jwb = $jawaban->get($soal->id_soal); @endphp
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <p class="mb-1 text-xs font-medium text-slate-500">Soal {{ $index + 1 }} &middot; Bobot {{ rtrim(rtrim(number_format($soal->bobot, 2, '.', ''), '0'), '.') }}</p>
                    <p class="mb-3 whitespace-pre-line text-sm font-medium text-slate-900">{{ $soal->pertanyaan }}</p>

                    @if($soal->tipe === \App\Enums\TipeSoalCbt::PilihanGanda)
                        <div class="space-y-2">
                            @foreach($soal->opsi as $opsi)
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50">
                                    <input type="radio" name="id_opsi" value="{{ $opsi->id_opsi }}" @checked($jwb && (int) $jwb->id_opsi === (int) $opsi->id_opsi)>
                                    <span class="font-semibold text-slate-600">{{ $opsi->label }}.</span>
                                    <span>{{ $opsi->teks }}</span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <textarea name="jawaban_essay" rows="5" placeholder="Tulis jawaban Anda..."
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $jwb?->jawaban_essay }}</textarea>
                    @endif

                    <div class="mt-3 flex items-center gap-3">
                        <button type="submit" formaction="{{ route('cbt.hasil.simpan', [$hasil, $soal]) }}" formmethod="POST"
                                class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Simpan Jawaban</button>
                        @if($jwb)
                            <span class="text-xs text-slate-500">Jawaban tersimpan.</span>
                        @endif
                    </div>
                </div>
            @endforeach

            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                <p class="mb-3 text-sm text-amber-900">Pastikan semua jawaban telah disimpan sebelum mengakhiri ujian. Setelah selesai, jawaban tidak dapat diubah.</p>
                <button type="submit" onclick="return confirm('Selesaikan ujian sekarang?')"
                        class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Selesaikan Ujian</button>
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
