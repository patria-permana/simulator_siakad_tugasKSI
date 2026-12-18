@extends('layouts.app')

@section('title', $item->exists ? 'Ubah Jadwal' : 'Tambah Jadwal')

@section('content')
    <form method="POST" action="{{ $item->exists ? route('akademik.jadwal.update', $item) : route('akademik.jadwal.store') }}"
          class="max-w-3xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @if($item->exists)
            @method('PUT')
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium text-slate-700">Mata Kuliah</label>
                <select name="kode_mk" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Pilih mata kuliah...</option>
                    @foreach($mataKuliah as $mk)
                        <option value="{{ $mk->kode_mk }}" @selected(old('kode_mk', $item->kode_mk) === $mk->kode_mk)>{{ $mk->kode_mk }} - {{ $mk->nama_mk }} ({{ $mk->sks }} SKS, {{ $mk->prodi?->nama_prodi }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Dosen Pengampu</label>
                <select name="nidn" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Pilih dosen...</option>
                    @foreach($dosen as $d)
                        <option value="{{ $d->nidn }}" @selected(old('nidn', $item->nidn) === $d->nidn)>{{ $d->nama_lengkap }} ({{ $d->nidn }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Kelas</label>
                <select name="kode_kls" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Pilih kelas...</option>
                    @foreach($kelas as $k)
                        <option value="{{ $k->kode_kls }}" @selected(old('kode_kls', $item->kode_kls) === $k->kode_kls)>{{ $k->nama_kelas }} ({{ $k->kode_kls }})</option>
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
                <label class="mb-1 block text-sm font-medium text-slate-700">Ruangan</label>
                <select name="id_ruang" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Pilih ruangan...</option>
                    @foreach($ruangan as $r)
                        <option value="{{ $r->id_ruang }}" @selected((string) old('id_ruang', $item->id_ruang) === (string) $r->id_ruang)>{{ $r->nama_ruang }} ({{ $r->kode_ruang }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Hari</label>
                <select name="hari" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($hari as $h)
                        <option value="{{ $h->value }}" @selected(old('hari', $item->hari?->value) === $h->value)>{{ $h->value }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Jam Mulai</label>
                <input type="time" name="jam_mulai" value="{{ old('jam_mulai', $item->jam_mulai ? substr($item->jam_mulai, 0, 5) : '') }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Jam Selesai</label>
                <input type="time" name="jam_selesai" value="{{ old('jam_selesai', $item->jam_selesai ? substr($item->jam_selesai, 0, 5) : '') }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Jenis Jadwal</label>
                <select name="jenis" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($jenis as $j)
                        <option value="{{ $j->value }}" @selected(old('jenis', $item->jenis?->value) === $j->value)>{{ $j->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium text-slate-700">Materi Ringkas (opsional)</label>
                <input type="text" name="materi_ringkas" value="{{ old('materi_ringkas', $item->materi_ringkas) }}" maxlength="255"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            <a href="{{ route('akademik.jadwal.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
        </div>
    </form>
@endsection
