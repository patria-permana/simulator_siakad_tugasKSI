@extends('layouts.app')

@section('title', $item->exists ? 'Ubah Kegiatan Kalender' : 'Tambah Kegiatan Kalender')

@section('content')
    <form method="POST" action="{{ $item->exists ? route('akademik.kalender.update', $item) : route('akademik.kalender.store') }}"
          class="max-w-xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @if($item->exists)
            @method('PUT')
        @endif
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Semester</label>
            <select name="id_semester" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach($semester as $s)
                    <option value="{{ $s->id_semester }}" @selected((string) old('id_semester', $item->id_semester) === (string) $s->id_semester)>{{ $s->nama_semester }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Nama Kegiatan</label>
            <input type="text" name="nama_kegiatan" value="{{ old('nama_kegiatan', $item->nama_kegiatan) }}" required maxlength="120"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Tanggal Mulai</label>
                <input type="datetime-local" name="tanggal_mulai"
                       value="{{ old('tanggal_mulai', $item->tanggal_mulai?->format('Y-m-d\TH:i')) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Tanggal Selesai</label>
                <input type="datetime-local" name="tanggal_selesai"
                       value="{{ old('tanggal_selesai', $item->tanggal_selesai?->format('Y-m-d\TH:i')) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Jenis Kegiatan</label>
            <select name="jenis_kegiatan" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach($jenis as $j)
                    <option value="{{ $j->value }}" @selected(old('jenis_kegiatan', $item->jenis_kegiatan?->value) === $j->value)>{{ $j->label() }} ({{ $j->value }})</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500">Pilih <strong>Input_Nilai</strong> untuk membuka jendela input nilai dosen, dan <strong>KRS</strong> untuk masa pengisian KRS mahasiswa.</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            <a href="{{ route('akademik.kalender.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
        </div>
    </form>
@endsection
