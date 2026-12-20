@extends('layouts.app')

@section('title', $course->nama_mk)

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="font-mono text-xs text-slate-500">{{ $course->kode_mk }} &middot; {{ $course->sks }} SKS</p>
                    <h2 class="mt-1 text-lg font-semibold text-slate-900">{{ $course->nama_mk }}</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ $course->nama_kelas ?? 'Tanpa kelas' }} &middot; {{ $course->nama_dosen ?? '-' }}
                    </p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $course->nama_prodi ?? '-' }} &middot; {{ $course->nama_semester ?? '-' }}
                    </p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $course->hari ?? '-' }} {{ $course->jam_mulai ? substr($course->jam_mulai, 0, 5) : '' }}@if($course->jam_selesai) - {{ substr($course->jam_selesai, 0, 5) }}@endif
                        &middot; {{ $course->ruangan ?? '-' }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    @if($bisaMengelola)
                        <span class="rounded-full bg-indigo-50 px-3 py-1 font-medium text-indigo-700">Pengelola</span>
                    @endif
                    @if($adalahPeserta)
                        <span class="rounded-full bg-emerald-50 px-3 py-1 font-medium text-emerald-700">Peserta</span>
                    @endif
                </div>
            </div>
            @if($course->deskripsi)
                <p class="mt-4 whitespace-pre-line border-t border-slate-100 pt-4 text-sm text-slate-700">{{ $course->deskripsi }}</p>
            @endif
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <div class="space-y-6 xl:col-span-2">
                <section class="space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-slate-900">Tugas</h3>
                        <span class="text-xs text-slate-500">{{ $assignments->count() }} tugas</span>
                    </div>

                    @if($bisaMengelola)
                        <details class="rounded-xl border border-slate-200 bg-white p-5">
                            <summary class="cursor-pointer text-sm font-semibold text-indigo-700">+ Tambah Tugas</summary>
                            <form method="POST" action="{{ route('assignments.store', $course->siakad_jadwal_id) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                                @csrf
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-xs font-medium text-slate-600">Judul Tugas</label>
                                        <input type="text" name="judul" value="{{ old('judul') }}" required maxlength="150"
                                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-xs font-medium text-slate-600">Deskripsi</label>
                                        <textarea name="deskripsi" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('deskripsi') }}</textarea>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-600">Batas Pengumpulan</label>
                                        <input type="datetime-local" name="due_at" value="{{ old('due_at') }}"
                                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-600">Skor Maksimal</label>
                                        <input type="number" name="max_score" value="{{ old('max_score', 100) }}" required min="1" max="100" step="0.01"
                                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-xs font-medium text-slate-600">Lampiran (opsional)</label>
                                        <input type="file" name="attachment" class="text-sm">
                                    </div>
                                </div>
                                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Tugas</button>
                            </form>
                        </details>
                    @endif

                    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Judul</th>
                                    <th class="px-4 py-3">Batas</th>
                                    @if($bisaMengelola)
                                        <th class="px-4 py-3 text-center">Terkumpul</th>
                                    @else
                                        <th class="px-4 py-3">Status Anda</th>
                                    @endif
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($assignments as $assignment)
                                    @php $pengumpulan = $submissionsSaya->get($assignment->id); @endphp
                                    <tr>
                                        <td class="px-4 py-3">
                                            <p class="font-medium text-slate-800">{{ $assignment->judul }}</p>
                                            <p class="text-xs text-slate-500">Skor maksimal {{ rtrim(rtrim(number_format($assignment->max_score, 2, '.', ''), '0'), '.') }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-500">
                                            {{ $assignment->due_at?->format('d-m-Y H:i') ?? 'Tanpa batas' }}
                                            @if($assignment->sudahLewat())
                                                <span class="mt-1 block text-rose-600">Lewat batas</span>
                                            @endif
                                        </td>
                                        @if($bisaMengelola)
                                            <td class="px-4 py-3 text-center">{{ $assignment->submissions_count }}</td>
                                        @else
                                            <td class="px-4 py-3 text-xs">
                                                @if($pengumpulan)
                                                    <span class="font-medium text-emerald-700">Dikumpulkan</span>
                                                    @if($pengumpulan->score !== null)
                                                        <span class="block text-slate-500">Nilai: {{ number_format($pengumpulan->score, 2) }}</span>
                                                    @endif
                                                @else
                                                    <span class="text-amber-700">Belum dikumpulkan</span>
                                                @endif
                                            </td>
                                        @endif
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('assignments.show', $assignment) }}" class="text-xs font-medium text-indigo-600 hover:underline">
                                                {{ $bisaMengelola ? 'Detail & Nilai' : 'Buka' }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada tugas pada mata kuliah ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-slate-900">Kuis</h3>
                        <span class="text-xs text-slate-500">{{ $quizzes->count() }} kuis</span>
                    </div>

                    @if($bisaMengelola)
                        <details class="rounded-xl border border-slate-200 bg-white p-5">
                            <summary class="cursor-pointer text-sm font-semibold text-indigo-700">+ Tambah Kuis</summary>
                            <form method="POST" action="{{ route('quizzes.store', $course->siakad_jadwal_id) }}" class="mt-4 space-y-4">
                                @csrf
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-xs font-medium text-slate-600">Judul Kuis</label>
                                        <input type="text" name="judul" value="{{ old('judul') }}" required maxlength="150"
                                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-xs font-medium text-slate-600">Deskripsi</label>
                                        <textarea name="deskripsi" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('deskripsi') }}</textarea>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-600">Mulai (opsional)</label>
                                        <input type="datetime-local" name="mulai_at" value="{{ old('mulai_at') }}"
                                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-600">Berakhir (opsional)</label>
                                        <input type="datetime-local" name="berakhir_at" value="{{ old('berakhir_at') }}"
                                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-slate-600">Durasi (menit)</label>
                                        <input type="number" name="durasi_menit" value="{{ old('durasi_menit', 30) }}" required min="1" max="600"
                                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    </div>
                                </div>
                                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Kuis</button>
                            </form>
                        </details>
                    @endif

                    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Judul</th>
                                    <th class="px-4 py-3">Jadwal</th>
                                    <th class="px-4 py-3 text-center">Soal</th>
                                    @if($bisaMengelola)
                                        <th class="px-4 py-3 text-center">Pengerjaan</th>
                                    @else
                                        <th class="px-4 py-3">Status Anda</th>
                                    @endif
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($quizzes as $quiz)
                                    @php $attempt = $attemptsSaya->get($quiz->id); @endphp
                                    <tr>
                                        <td class="px-4 py-3">
                                            <p class="font-medium text-slate-800">{{ $quiz->judul }}</p>
                                            <p class="text-xs text-slate-500">{{ $quiz->durasi_menit }} menit</p>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-500">
                                            <p>Mulai: {{ $quiz->mulai_at?->format('d-m-Y H:i') ?? 'Kapan saja' }}</p>
                                            <p>Berakhir: {{ $quiz->berakhir_at?->format('d-m-Y H:i') ?? 'Tanpa batas' }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-center">{{ $quiz->questions_count }}</td>
                                        @if($bisaMengelola)
                                            <td class="px-4 py-3 text-center">{{ $quiz->attempts_count }}</td>
                                        @else
                                            <td class="px-4 py-3 text-xs">
                                                @if($attempt)
                                                    <span class="font-medium text-slate-700">{{ $attempt->status->value }}</span>
                                                    @if($attempt->skor !== null)
                                                        <span class="block text-slate-500">Skor: {{ number_format($attempt->skor, 2) }}</span>
                                                    @endif
                                                @else
                                                    <span class="text-slate-500">Belum dikerjakan</span>
                                                @endif
                                            </td>
                                        @endif
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('quizzes.show', $quiz) }}" class="text-xs font-medium text-indigo-600 hover:underline">
                                                {{ $bisaMengelola ? 'Kelola Kuis' : ($attempt ? 'Lihat' : 'Buka') }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada kuis pada mata kuliah ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <aside class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h3 class="text-sm font-semibold text-slate-900">Peserta Mata Kuliah</h3>
                    <p class="mt-1 text-xs text-slate-500">{{ count($peserta) }} mahasiswa terdaftar</p>
                    <div class="mt-3 max-h-96 space-y-2 overflow-y-auto">
                        @forelse($peserta as $mhs)
                            <div class="rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 text-sm">
                                <p class="font-medium text-slate-800">{{ $mhs['nama'] ?? '-' }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ $mhs['nim'] ?? '-' }}
                                    @if(! empty($mhs['prodi']['nama_prodi']))
                                        &middot; {{ $mhs['prodi']['nama_prodi'] }}
                                    @endif
                                </p>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">Belum ada peserta yang disetujui.</p>
                        @endforelse
                    </div>
                </div>
            </aside>
        </div>

        <a href="{{ route('courses.index') }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali ke daftar mata kuliah</a>
    </div>
@endsection
