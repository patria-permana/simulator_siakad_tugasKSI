@extends('layouts.app')

@section('title', $item->exists ? 'Ubah Dosen' : 'Tambah Dosen')

@section('content')
    <form method="POST" action="{{ $item->exists ? route('master.dosen.update', $item) : route('master.dosen.store') }}"
          class="max-w-3xl space-y-5 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @if($item->exists)
            @method('PUT')
        @endif

        <div>
            <h3 class="mb-3 text-sm font-semibold text-slate-900">Data Dosen</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">NIDN</label>
                    <input type="text" name="nidn" value="{{ old('nidn', $item->nidn) }}" required maxlength="20"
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
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">Nama (tanpa gelar)</label>
                    <input type="text" name="nama" value="{{ old('nama', $item->nama) }}" required maxlength="100"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Gelar Depan</label>
                    <input type="text" name="gelar_depan" value="{{ old('gelar_depan', $item->gelar_depan) }}" maxlength="30"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Gelar Belakang</label>
                    <input type="text" name="gelar_belakang" value="{{ old('gelar_belakang', $item->gelar_belakang) }}" maxlength="50"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Email Kampus</label>
                    <input type="email" name="email_kampus" value="{{ old('email_kampus', $item->email_kampus) }}" maxlength="100"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">No. HP</label>
                    <input type="text" name="no_hp" value="{{ old('no_hp', $item->no_hp) }}" maxlength="20"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
            <a href="{{ route('master.dosen.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
        </div>
    </form>
@endsection
