@extends('layouts.app')

@section('title', 'Kuis - '.$quiz->judul)

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="font-mono text-xs text-slate-500">
                <a href="{{ route('courses.show', $course->siakad_jadwal_id) }}" class="hover:text-indigo-600">{{ $course->kode_mk }}</a>
                &middot; {{ $course->nama_mk }} &middot; {{ $course->nama_kelas ?? '-' }}
            </p>
            <h2 class="mt-1 text-lg font-semibold text-slate-900">{{ $quiz->judul }}</h2>
            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs text-slate-500">Mulai</dt>
                    <dd class="font-medium text-slate-800">{{ $quiz->mulai_at?->format('d-m-Y H:i') ?? 'Kapan saja' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Berakhir</dt>
                    <dd class="font-medium text-slate-800">{{ $quiz->berakhir_at?->format('d-m-Y H:i') ?? 'Tanpa batas' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Durasi</dt>
                    <dd class="font-medium text-slate-800">{{ $quiz->durasi_menit }} menit</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Soal & Bobot</dt>
                    <dd class="font-medium text-slate-800">{{ $quiz->questions->count() }} soal &middot; total {{ rtrim(rtrim(number_format($quiz->totalBobot(), 2, '.', ''), '0'), '.') }}</dd>
                </div>
            </dl>
            @if($quiz->deskripsi)
                <p class="mt-4 whitespace-pre-line border-t border-slate-100 pt-4 text-sm text-slate-700">{{ $quiz->deskripsi }}</p>
            @endif
        </div>

        @if($adalahPeserta)
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <h3 class="mb-2 text-sm font-semibold text-slate-900">Pengerjaan Kuis</h3>
                @if($attemptSaya)
                    <p class="text-sm text-slate-600">
                        Status Anda: <strong>{{ $attemptSaya->status->value }}</strong>
                        @if($attemptSaya->skor !== null)
                            &middot; Skor: <strong>{{ number_format($attemptSaya->skor, 2) }}</strong>
                        @endif
                    </p>
                    <a href="{{ route('quiz-attempts.show', $attemptSaya) }}"
                       class="mt-3 inline-block rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                        {{ $attemptSaya->status === \App\Enums\StatusPengerjaanKuis::SedangDikerjakan ? 'Lanjutkan Mengerjakan' : 'Lihat Hasil' }}
                    </a>
                @elseif($quiz->questions->isEmpty())
                    <p class="text-sm text-slate-500">Kuis belum memiliki soal.</p>
                @elseif(! $quiz->sudahDimulai())
                    <p class="text-sm text-amber-700">Kuis belum dimulai. Jadwal mulai: {{ $quiz->mulai_at?->format('d-m-Y H:i') }}.</p>
                @elseif($quiz->sudahBerakhir())
                    <p class="text-sm text-rose-700">Kuis sudah berakhir pada {{ $quiz->berakhir_at?->format('d-m-Y H:i') }}.</p>
                @else
                    <p class="text-sm text-slate-600">Anda memiliki waktu {{ $quiz->durasi_menit }} menit setelah memulai. Jawaban hanya dapat diubah sebelum kuis diselesaikan.</p>
                    <form method="POST" action="{{ route('quiz-attempts.start', $quiz) }}" class="mt-3"
                          onsubmit="return confirm('Mulai mengerjakan kuis sekarang?')">
                        @csrf
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Mulai Mengerjakan</button>
                    </form>
                @endif
            </div>
        @endif

        @if($bisaMengelola)
            <details class="rounded-xl border border-slate-200 bg-white p-5">
                <summary class="cursor-pointer text-sm font-semibold text-slate-900">Ubah Kuis</summary>
                <form method="POST" action="{{ route('quizzes.update', $quiz) }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-slate-600">Judul Kuis</label>
                            <input type="text" name="judul" value="{{ old('judul', $quiz->judul) }}" required maxlength="150"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-slate-600">Deskripsi</label>
                            <textarea name="deskripsi" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('deskripsi', $quiz->deskripsi) }}</textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Mulai</label>
                            <input type="datetime-local" name="mulai_at" value="{{ old('mulai_at', $quiz->mulai_at?->format('Y-m-d\TH:i')) }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Berakhir</label>
                            <input type="datetime-local" name="berakhir_at" value="{{ old('berakhir_at', $quiz->berakhir_at?->format('Y-m-d\TH:i')) }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Durasi (menit)</label>
                            <input type="number" name="durasi_menit" value="{{ old('durasi_menit', $quiz->durasi_menit) }}" required min="1" max="600"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Perubahan</button>
                </form>
                <form method="POST" action="{{ route('quizzes.destroy', $quiz) }}" class="mt-3 border-t border-slate-100 pt-3"
                      onsubmit="return confirm('Hapus kuis ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus Kuis</button>
                </form>
            </details>

            <details class="rounded-xl border border-slate-200 bg-white p-5" @if($errors->any() && ! $quiz->questions->count()) open @endif>
                <summary class="cursor-pointer text-sm font-semibold text-indigo-700">+ Tambah Soal</summary>
                <div class="mt-4">
                    @include('quizzes._question-form', [
                        'action' => route('quiz-questions.store', $quiz),
                        'method' => 'POST',
                        'question' => null,
                        'uid' => 'baru',
                        'submitLabel' => 'Tambah Soal',
                    ])
                </div>
            </details>

            <section class="space-y-3">
                <h3 class="text-sm font-semibold text-slate-900">Daftar Soal ({{ $quiz->questions->count() }})</h3>
                @forelse($quiz->questions as $index => $question)
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="text-xs font-medium text-slate-500">
                                    Soal {{ $index + 1 }} &middot; {{ $question->tipe->value }} &middot;
                                    Bobot {{ rtrim(rtrim(number_format($question->bobot, 2, '.', ''), '0'), '.') }}
                                    @if($question->urutan)
                                        &middot; Urutan {{ $question->urutan }}
                                    @endif
                                </p>
                                <p class="mt-1 whitespace-pre-line text-sm font-medium text-slate-900">{{ $question->pertanyaan }}</p>
                            </div>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600">{{ $question->answers->count() }} jawaban</span>
                        </div>

                        @if($question->tipe === \App\Enums\TipeSoal::PilihanGanda)
                            <ul class="mt-3 space-y-1 text-sm text-slate-600">
                                @foreach($question->options as $opsi)
                                    <li class="{{ $opsi->is_benar ? 'font-semibold text-emerald-700' : '' }}">
                                        {{ $opsi->label }}. {{ $opsi->teks }}
                                        @if($opsi->is_benar)
                                            <span class="ml-1 text-xs">(jawaban benar)</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <details class="mt-3 border-t border-slate-100 pt-3">
                            <summary class="cursor-pointer text-xs font-medium text-indigo-600">Ubah Soal</summary>
                            <div class="mt-3">
                                @include('quizzes._question-form', [
                                    'action' => route('quiz-questions.update', $question),
                                    'method' => 'PUT',
                                    'question' => $question,
                                    'uid' => 'soal-'.$question->id,
                                    'submitLabel' => 'Simpan Perubahan',
                                ])
                            </div>
                        </details>

                        @if($question->answers->isEmpty())
                            <form method="POST" action="{{ route('quiz-questions.destroy', $question) }}" class="mt-3"
                                  onsubmit="return confirm('Hapus soal ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Hapus Soal</button>
                            </form>
                        @else
                            <p class="mt-3 text-xs text-slate-400">Soal tidak dapat dihapus karena sudah memiliki jawaban peserta.</p>
                        @endif
                    </div>
                @empty
                    <div class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">
                        Belum ada soal. Tambahkan soal pilihan ganda atau essay terlebih dahulu.
                    </div>
                @endforelse
            </section>

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-4 py-3">
                    <h3 class="text-sm font-semibold text-slate-900">Pengerjaan Mahasiswa ({{ $attempts->count() }})</h3>
                </div>
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Mahasiswa</th>
                            <th class="px-4 py-3">Mulai</th>
                            <th class="px-4 py-3">Selesai</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-center">Skor</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($attempts as $attempt)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-800">{{ $attempt->user?->namaTampilan() ?? '-' }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $attempt->user?->nim ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500">{{ $attempt->dimulai_at?->format('d-m-Y H:i') }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500">{{ $attempt->selesai_at?->format('d-m-Y H:i') ?? '-' }}</td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ $attempt->status->value }}</td>
                                <td class="px-4 py-3 text-center">{{ $attempt->skor !== null ? number_format($attempt->skor, 2) : '-' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('quiz-attempts.show', $attempt) }}" class="text-xs font-medium text-indigo-600 hover:underline">Lihat / Nilai</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada mahasiswa yang mengerjakan kuis ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        <a href="{{ route('courses.show', $course->siakad_jadwal_id) }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali ke mata kuliah</a>
    </div>
@endsection
