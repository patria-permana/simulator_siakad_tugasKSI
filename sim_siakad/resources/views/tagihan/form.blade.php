@extends('layouts.app')

@section('title', $item->exists ? 'Ubah Tagihan' : 'Tambah Tagihan')

@section('content')
    <form method="POST" action="{{ $item->exists ? route('akademik.tagihan.update', $item) : route('akademik.tagihan.store') }}"
          class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @if($item->exists)
            @method('PUT')
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium text-slate-700">Mahasiswa</label>
                <select name="nim" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Pilih mahasiswa...</option>
                    @foreach($mahasiswa as $m)
                        <option value="{{ $m->nim }}" @selected(old('nim', $item->nim) === $m->nim)>{{ $m->nim }} - {{ $m->nama }} ({{ $m->prodi?->nama_prodi }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Semester</label>
                <select name="id_semester" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($semester as $s)
                        <option value="{{ $s->id_semester }}" @selected((string) old('id_semester', $item->id_semester) === (string) $s->id_semester)>{{ $s->nama_semester }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Jenis Tagihan</label>
                <input type="text" name="jenis_tagihan" value="{{ old('jenis_tagihan', $item->jenis_tagihan) }}" required maxlength="100" placeholder="UKT / SPP / Praktikum"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Nominal (Rp)</label>
                <input type="number" name="nominal" value="{{ old('nominal', $item->nominal) }}" required min="0" step="1000"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Status Bayar</label>
                <select name="status_bayar" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($statusBayar as $sb)
                        <option value="{{ $sb->value }}" @selected(old('status_bayar', $item->status_bayar?->value ?? 'Belum Bayar') === $sb->value)>{{ $sb->value }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Tanggal Bayar (opsional)</label>
                <input type="datetime-local" name="tanggal_bayar"
                       value="{{ old('tanggal_bayar', $item->tanggal_bayar?->format('Y-m-d\TH:i')) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            <a href="{{ route('akademik.tagihan.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
        </div>
    </form>
@endsection
