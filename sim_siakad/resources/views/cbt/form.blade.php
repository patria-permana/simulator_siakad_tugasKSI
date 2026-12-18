@extends('layouts.app')

@section('title', 'Ubah Ujian CBT')

@section('content')
    <div class="max-w-2xl space-y-4">
        <form method="POST" action="{{ route('cbt.update', $item) }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6">
            @csrf
            @method('PUT')
            <h2 class="text-base font-semibold text-slate-900">Ubah Ujian CBT</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Judul Ujian</label>
                    <input type="text" name="judul_ujian" value="{{ old('judul_ujian', $item->judul_ujian) }}" required maxlength="150"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Jenis</label>
                    <select name="jenis" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($jenis as $j)
                            <option value="{{ $j->value }}" @selected(old('jenis', $item->jenis?->value) === $j->value)>{{ $j->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Durasi (menit)</label>
                    <input type="number" name="durasi_menit" value="{{ old('durasi_menit', $item->durasi_menit) }}" required min="1" max="600"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Waktu Mulai</label>
                    <input type="datetime-local" name="waktu_mulai"
                           value="{{ old('waktu_mulai', $item->waktu_mulai?->format('Y-m-d\TH:i')) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="flex items-center gap-3">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('cbt.show', $item) }}" class="text-sm text-slate-600 hover:underline">Batal</a>
            </div>
        </form>
    </div>
@endsection
