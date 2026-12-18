@extends('layouts.app')

@section('title', $user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna')

@section('content')
    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
          class="max-w-2xl space-y-5 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @if($user->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Username</label>
                <input type="text" name="username" value="{{ old('username', $user->username) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Status Akun</label>
                <select name="status_akun" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($statusAkun as $status)
                        <option value="{{ $status->value }}" @selected(old('status_akun', $user->status_akun?->value ?? 'aktif') === $status->value)>{{ $status->value }}</option>
                    @endforeach
                </select>
            </div>
            @unless($user->exists)
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Password</label>
                    <input type="password" name="password" required minlength="8"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Role Awal (opsional)</label>
                    <select name="role_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">- Tanpa role -</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->id_role }}" @selected((string) old('role_id') === (string) $role->id_role)>{{ $role->nama_role }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Program Studi (untuk role berlingkup prodi)</label>
                    <select name="id_prodi" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">- Tidak ada -</option>
                        @foreach($prodi as $p)
                            <option value="{{ $p->id_prodi }}" @selected((string) old('id_prodi') === (string) $p->id_prodi)>{{ $p->nama_prodi }}</option>
                        @endforeach
                    </select>
                </div>
            @endunless
        </div>

        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            <a href="{{ $user->exists ? route('admin.users.show', $user) : route('admin.users.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
        </div>
    </form>
@endsection
