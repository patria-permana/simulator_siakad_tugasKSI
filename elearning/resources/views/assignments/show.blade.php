@extends('layouts.app')

@section('title', 'Detail Tugas - '.$assignment->judul)

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="font-mono text-xs text-slate-500">
                <a href="{{ route('courses.show', $course->siakad_jadwal_id) }}" class="hover:text-indigo-600">{{ $course->kode_mk }}</a>
                &middot; {{ $course->nama_mk }} &middot; {{ $course->nama_kelas ?? '-' }}
            </p>
            <h2 class="mt-1 text-lg font-semibold text-slate-900">{{ $assignment->judul }}</h2>
            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                <div>
                    <dt class="text-xs text-slate-500">Batas Pengumpulan</dt>
                    <dd class="font-medium text-slate-800">{{ $assignment->due_at?->format('d-m-Y H:i') ?? 'Tanpa batas' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Skor Maksimal</dt>
                    <dd class="font-medium text-slate-800">{{ rtrim(rtrim(number_format($assignment->max_score, 2, '.', ''), '0'), '.') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Dibuat oleh</dt>
                    <dd class="font-medium text-slate-800">{{ $assignment->creator?->namaTampilan() ?? '-' }}</dd>
                </div>
            </dl>
            @if($assignment->deskripsi)
                <p class="mt-4 whitespace-pre-line border-t border-slate-100 pt-4 text-sm text-slate-700">{{ $assignment->deskripsi }}</p>
            @endif
            @if($assignment->attachment_path)
                <p class="mt-3 text-sm">
                    <a href="{{ route('assignments.attachment', $assignment) }}" class="font-medium text-indigo-600 hover:underline">
                        Unduh lampiran: {{ $assignment->attachment_name ?? basename($assignment->attachment_path) }}
                    </a>
                </p>
            @endif
        </div>

        @if($bisaMengelola)
            <details class="rounded-xl border border-slate-200 bg-white p-5">
                <summary class="cursor-pointer text-sm font-semibold text-slate-900">Ubah Tugas</summary>
                <form method="POST" action="{{ route('assignments.update', $assignment) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-slate-600">Judul Tugas</label>
                            <input type="text" name="judul" value="{{ old('judul', $assignment->judul) }}" required maxlength="150"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-slate-600">Deskripsi</label>
                            <textarea name="deskripsi" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('deskripsi', $assignment->deskripsi) }}</textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Batas Pengumpulan</label>
                            <input type="datetime-local" name="due_at" value="{{ old('due_at', $assignment->due_at?->format('Y-m-d\TH:i')) }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Skor Maksimal</label>
                            <input type="number" name="max_score" value="{{ old('max_score', $assignment->max_score) }}" required min="1" max="100" step="0.01"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-slate-600">Ganti Lampiran (opsional)</label>
                            <input type="file" name="attachment" class="text-sm">
                            @if($assignment->attachment_path)
                                <label class="mt-2 flex items-center gap-2 text-xs text-slate-600">
                                    <input type="checkbox" name="hapus_lampiran" value="1"> Hapus lampiran saat ini
                                </label>
                            @endif
                        </div>
                    </div>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Perubahan</button>
                </form>
                <form method="POST" action="{{ route('assignments.destroy', $assignment) }}" class="mt-3 border-t border-slate-100 pt-3"
                      onsubmit="return confirm('Hapus tugas ini beserta seluruh pengumpulannya?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus Tugas</button>
                </form>
            </details>
        @endif

        @if($adalahPeserta)
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Pengumpulan Anda</h3>
                @if($submissionSaya)
                    <div class="rounded-lg bg-slate-50 p-3 text-sm text-slate-700">
                        <p>
                            Berkas:
                            <a href="{{ route('submissions.download', $submissionSaya) }}" class="font-medium text-indigo-600 hover:underline">
                                {{ $submissionSaya->file_name }}
                            </a>
                        </p>
                        <p class="mt-1 text-xs text-slate-500">Dikumpulkan {{ $submissionSaya->submitted_at?->format('d-m-Y H:i') }}</p>
                        @if($submissionSaya->catatan)
                            <p class="mt-1 whitespace-pre-line text-xs text-slate-600">Catatan: {{ $submissionSaya->catatan }}</p>
                        @endif
                        <p class="mt-2 text-sm">
                            Nilai:
                            @if($submissionSaya->score !== null)
                                <strong>{{ number_format($submissionSaya->score, 2) }}</strong> / {{ rtrim(rtrim(number_format($assignment->max_score, 2, '.', ''), '0'), '.') }}
                            @else
                                <span class="text-slate-500">Belum dinilai</span>
                            @endif
                        </p>
                        @if($submissionSaya->feedback)
                            <p class="mt-1 whitespace-pre-line text-xs text-slate-600">Umpan balik: {{ $submissionSaya->feedback }}</p>
                        @endif
                    </div>
                @else
                    <p class="text-sm text-slate-500">Anda belum mengumpulkan tugas ini.</p>
                @endif

                @if($assignment->sudahLewat())
                    <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        Batas waktu pengumpulan tugas telah lewat.
                    </p>
                @else
                    <form method="POST" action="{{ route('assignments.submit', $assignment) }}" enctype="multipart/form-data" class="mt-4 space-y-3 border-t border-slate-100 pt-4">
                        @csrf
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Berkas Tugas (maks 10MB)</label>
                            <input type="file" name="file" required class="text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Catatan (opsional)</label>
                            <textarea name="catatan" rows="2" maxlength="1000" class="w-full max-w-xl rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan', $submissionSaya?->catatan) }}</textarea>
                        </div>
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            {{ $submissionSaya ? 'Kumpul Ulang' : 'Kumpulkan Tugas' }}
                        </button>
                    </form>
                @endif
            </div>
        @endif

        @if($bisaMengelola)
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-4 py-3">
                    <h3 class="text-sm font-semibold text-slate-900">Pengumpulan Mahasiswa ({{ $submissions->count() }})</h3>
                </div>
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Mahasiswa</th>
                            <th class="px-4 py-3">Waktu Kumpul</th>
                            <th class="px-4 py-3">Berkas</th>
                            <th class="px-4 py-3">Nilai & Umpan Balik</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($submissions as $submission)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-800">{{ $submission->user?->namaTampilan() ?? '-' }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $submission->user?->nim ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500">{{ $submission->submitted_at?->format('d-m-Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('submissions.download', $submission) }}" class="text-indigo-600 hover:underline">{{ $submission->file_name }}</a>
                                    @if($submission->catatan)
                                        <p class="mt-1 whitespace-pre-line text-xs text-slate-500">{{ $submission->catatan }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('submissions.grade', $submission) }}" class="space-y-2">
                                        @csrf
                                        <div class="flex flex-wrap items-center gap-2">
                                            <input type="number" name="score" step="0.01" min="0" max="{{ $assignment->max_score }}"
                                                   value="{{ $submission->score }}" required placeholder="Nilai"
                                                   class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-sm">
                                            <span class="text-xs text-slate-500">/ {{ rtrim(rtrim(number_format($assignment->max_score, 2, '.', ''), '0'), '.') }}</span>
                                        </div>
                                        <input type="text" name="feedback" value="{{ $submission->feedback }}" maxlength="2000" placeholder="Umpan balik (opsional)"
                                               class="w-full min-w-48 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                        <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1 text-xs font-medium text-white hover:bg-slate-700">Simpan Nilai</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada mahasiswa yang mengumpulkan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        <a href="{{ route('courses.show', $course->siakad_jadwal_id) }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali ke mata kuliah</a>
    </div>
@endsection
