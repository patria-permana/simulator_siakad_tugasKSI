@extends('layouts.app')

@section('title', $item->exists ? 'Ubah Mahasiswa' : 'Tambah Mahasiswa')

@section('content')
    <form method="POST" action="{{ $item->exists ? route('master.mahasiswa.update', $item) : route('master.mahasiswa.store') }}"
          class="max-w-3xl space-y-5 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @if($item->exists)
            @method('PUT')
        @endif

        <div>
            <h3 class="mb-3 text-sm font-semibold text-slate-900">Data Mahasiswa</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">NIM</label>
                    <input type="text" name="nim" value="{{ old('nim', $item->nim) }}" required maxlength="20"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Nama Lengkap</label>
                    <input type="text" name="nama" value="{{ old('nama', $item->nama) }}" required maxlength="100"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Program Studi</label>
                    <select name="id_prodi" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($prodi as $p)
                            <option value="{{ $p->id_prodi }}" @selected((string) old('id_prodi', $item->id_prodi) === (string) $p->id_prodi)>{{ $p->nama_prodi }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Kelas</label>
                    <select name="kode_kls" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">- Tanpa kelas -</option>
                        @foreach($kelas as $k)
                            <option value="{{ $k->kode_kls }}" @selected(old('kode_kls', $item->kode_kls) === $k->kode_kls)>{{ $k->nama_kelas }} ({{ $k->kode_kls }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Angkatan</label>
                    <input type="number" name="angkatan" value="{{ old('angkatan', $item->angkatan ?? date('Y')) }}" required min="2000" max="2100"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Status Mahasiswa</label>
                    <select name="status_mhs" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($status as $s)
                            <option value="{{ $s->value }}" @selected(old('status_mhs', $item->status_mhs?->value ?? 'Aktif') === $s->value)>{{ $s->value }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="border-t border-slate-100 pt-5">
            <h3 class="mb-3 text-sm font-semibold text-slate-900">Akun Pengguna</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Username</label>
                    <input type="text" name="username" value="{{ old('username', $user?->username) }}" required maxlength="50"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user?->email) }}" required maxlength="100"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                @unless($item->exists)
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Password Awal</label>
                        <input type="password" name="password" required minlength="8"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                @endunless
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            <a href="{{ route('master.mahasiswa.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
        </div>
    </form>
@endsection
