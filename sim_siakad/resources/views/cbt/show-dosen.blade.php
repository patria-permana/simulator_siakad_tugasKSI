@extends('layouts.app')

@section('title', 'Kelola Ujian - '.$ujian->judul_ujian)

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5">
            <div>
                <h2 class="text-base font-semibold text-slate-900">{{ $ujian->judul_ujian }}</h2>
                <p class="text-sm text-slate-600">
                    {{ $ujian->jadwal?->mataKuliah?->nama_mk }} ({{ $ujian->jadwal?->kode_mk }}) &middot;
                    {{ $ujian->jadwal?->kelas?->nama_kelas }} &middot; {{ $ujian->jadwal?->dosen?->nama_lengkap }}
                </p>
                <p class="text-xs text-slate-500">
                    {{ $ujian->jenis->value }} &middot; Mulai {{ $ujian->waktu_mulai->format('d-m-Y H:i') }} &middot; Durasi {{ $ujian->durasi_menit }} menit
                </p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('cbt.edit', $ujian) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50">Ubah Ujian</a>
                <a href="{{ route('cbt.kelola', $ujian->id_jdwl) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50">Daftar Ujian</a>
            </div>
        </div>

        <div class="space-y-4">
            <h3 class="text-sm font-semibold text-slate-900">Bank Soal ({{ $ujian->soal->count() }} soal)</h3>
            @forelse($ujian->soal as $index => $soal)
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <p class="text-xs font-medium text-slate-500">Soal {{ $index + 1 }} &middot; {{ $soal->tipe->value }} &middot; Bobot {{ rtrim(rtrim(number_format($soal->bobot, 2, '.', ''), '0'), '.') }}</p>
                        <form method="POST" action="{{ route('cbt.soal.destroy', $soal) }}" onsubmit="return confirm('Hapus soal ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-rose-600 hover:underline">Hapus Soal</button>
                        </form>
                    </div>
                    <p class="mb-3 whitespace-pre-line text-sm font-medium text-slate-900">{{ $soal->pertanyaan }}</p>
                    @if($soal->tipe === \App\Enums\TipeSoalCbt::PilihanGanda)
                        <ul class="mb-3 space-y-1 text-sm text-slate-600">
                            @foreach($soal->opsi as $opsi)
                                <li class="{{ $opsi->is_benar ? 'font-semibold text-emerald-700' : '' }}">{{ $opsi->label }}. {{ $opsi->teks }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <details class="text-sm">
                        <summary class="cursor-pointer text-xs font-medium text-indigo-600">Ubah Soal</summary>
                        <div class="mt-3">
                            @include('cbt._soal-form', [
                                'uid' => 'edit-'.$soal->id_soal,
                                'soal' => $soal,
                                'action' => route('cbt.soal.update', $soal),
                                'method' => 'PUT',
                                'submitLabel' => 'Simpan Perubahan Soal',
                            ])
                        </div>
                    </details>
                </div>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-500">Belum ada soal pada ujian ini.</div>
            @endforelse

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Tambah Soal</h3>
                @include('cbt._soal-form', [
                    'uid' => 'tambah',
                    'soal' => null,
                    'action' => route('cbt.soal.store', $ujian),
                    'method' => 'POST',
                    'submitLabel' => 'Tambah Soal',
                ])
            </div>
        </div>

        <div class="space-y-4">
            <h3 class="text-sm font-semibold text-slate-900">Hasil Pengerjaan ({{ $hasil->count() }} peserta)</h3>
            @forelse($hasil as $h)
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $h->mahasiswa?->nama ?? $h->nim }} <span class="font-mono text-xs font-normal text-slate-500">({{ $h->nim }})</span></p>
                            <p class="text-xs text-slate-500">
                                Status: {{ $h->status->value }}
                                &middot; Mulai: {{ $h->waktu_mulai_kerja?->format('d-m-Y H:i') ?? '-' }}
                                &middot; Selesai: {{ $h->waktu_selesai?->format('d-m-Y H:i') ?? '-' }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-lg bg-slate-50 px-3 py-1.5 text-sm font-bold text-slate-900">
                                Skor: {{ $h->skor !== null ? number_format($h->skor, 2) : '-' }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-3 space-y-3">
                        @foreach($ujian->soal as $soal)
                            @php
                                $jwb = $h->jawaban->firstWhere('id_soal', $soal->id_soal);
                                $isEssay = $soal->tipe === \App\Enums\TipeSoalCbt::Essay;
                            @endphp
                            <div class="rounded-lg border border-slate-100 bg-slate-50 p-3 text-sm">
                                <p class="text-xs font-medium text-slate-500">Soal #{{ $soal->urutan }} &middot; {{ $soal->tipe->value }} &middot; Bobot {{ rtrim(rtrim(number_format($soal->bobot, 2, '.', ''), '0'), '.') }}</p>
                                <p class="mt-1 text-slate-700">{{ \Illuminate\Support\Str::limit($soal->pertanyaan, 120) }}</p>
                                @if($isEssay)
                                    <p class="mt-2 whitespace-pre-line rounded bg-white p-2 text-slate-700">{{ $jwb?->jawaban_essay ?: 'Tidak dijawab.' }}</p>
                                    @if($jwb)
                                        <form method="POST" action="{{ route('cbt.jawaban.nilai', $jwb) }}" class="mt-2 flex flex-wrap items-center gap-2">
                                            @csrf
                                            <label class="text-xs text-slate-600">Skor (0 - {{ rtrim(rtrim(number_format($soal->bobot, 2, '.', ''), '0'), '.') }})</label>
                                            <input type="number" name="skor" step="0.01" min="0" max="{{ $soal->bobot }}" value="{{ $jwb->skor }}"
                                                   class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-sm" required>
                                            <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1 text-xs font-semibold text-white hover:bg-indigo-700">Simpan Skor</button>
                                        </form>
                                    @endif
                                @else
                                    <p class="mt-2 text-xs {{ $jwb?->is_benar ? 'text-emerald-700' : 'text-rose-700' }}">
                                        @if($jwb)
                                            {{ $jwb->is_benar ? 'Benar' : 'Salah' }} &middot; Skor {{ rtrim(rtrim(number_format((float) $jwb->skor, 2, '.', ''), '0'), '.') }}
                                        @else
                                            Tidak dijawab
                                        @endif
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <details class="mt-3 text-sm">
                        <summary class="cursor-pointer text-xs font-medium text-indigo-600">Nilai Manual (skor akhir)</summary>
                        <form method="POST" action="{{ route('cbt.hasil.nilai-manual', $h) }}" class="mt-2 flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="number" name="skor" step="0.01" min="0" max="100" value="{{ $h->skor }}" required
                                   class="w-28 rounded-lg border border-slate-300 px-2 py-1 text-sm">
                            <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1 text-xs font-semibold text-white hover:bg-slate-700">Simpan Skor Akhir</button>
                        </form>
                    </details>
                </div>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-500">Belum ada peserta yang mengerjakan ujian ini.</div>
            @endforelse
        </div>

        <a href="{{ route('cbt.index') }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali</a>
    </div>
@endsection
