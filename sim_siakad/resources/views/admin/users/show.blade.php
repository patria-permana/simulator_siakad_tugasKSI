@extends('layouts.app')

@section('title', 'Detail Pengguna')

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $user->username }}</h2>
                    <p class="text-sm text-slate-500">{{ $user->email }}</p>
                    <div class="mt-2 flex flex-wrap gap-2 text-xs">
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 font-medium text-slate-700">Status: {{ $user->status_akun->value }}</span>
                        @if($user->mahasiswa)
                            <span class="rounded-full bg-indigo-50 px-2.5 py-1 font-medium text-indigo-700">Mahasiswa {{ $user->mahasiswa->nim }} &middot; {{ $user->mahasiswa->nama }} &middot; {{ $user->mahasiswa->prodi?->nama_prodi }}</span>
                        @endif
                        @if($user->dosen)
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 font-medium text-emerald-700">Dosen {{ $user->dosen->nidn }} &middot; {{ $user->dosen->nama_lengkap }}</span>
                        @endif
                    </div>
                    <p class="mt-2 text-xs text-slate-500">
                        OTP terakhir: {{ $user->last_otp_verified_at?->format('d-m-Y H:i') ?? '-' }} &middot;
                        Login terakhir: {{ $user->last_login_at?->format('d-m-Y H:i') ?? '-' }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.users.edit', $user) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50">Ubah</a>
                    @if($user->mahasiswa)
                        <form method="POST" action="{{ route('impersonate.start', $user) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-amber-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-amber-700">Login sebagai Mahasiswa</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-6">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Role Aktif</h3>
                <ul class="mb-4 space-y-2">
                    @forelse($user->activeRoles as $ur)
                        <li class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm">
                            <span>
                                <strong>{{ $ur->role?->nama_role }}</strong>
                                @if($ur->id_prodi)
                                    <span class="text-xs text-slate-500">({{ $ur->prodi?->nama_prodi }})</span>
                                @endif
                            </span>
                            <form method="POST" action="{{ route('admin.users.roles.destroy', [$user, $ur]) }}" onsubmit="return confirm('Cabut role ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-rose-600 hover:underline">Cabut</button>
                            </form>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Belum ada role.</li>
                    @endforelse
                </ul>

                <form method="POST" action="{{ route('admin.users.roles.store', $user) }}" class="space-y-3 border-t border-slate-100 pt-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Tambah Role</label>
                        <select name="role_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Pilih role...</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id_role }}">{{ $role->nama_role }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Program Studi (wajib untuk admin_prodi/kaprodi/ketua_jurusan)</label>
                        <select name="id_prodi" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">- Tidak ada -</option>
                            @foreach($prodi as $p)
                                <option value="{{ $p->id_prodi }}">{{ $p->nama_prodi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1.5 text-sm font-medium text-white hover:bg-slate-700">Tambah Role</button>
                </form>
            </div>

            <div class="space-y-6">
                <div class="rounded-xl border border-slate-200 bg-white p-6">
                    <h3 class="mb-3 text-sm font-semibold text-slate-900">Reset Password</h3>
                    <p class="mb-3 text-xs text-slate-500">Password akan direset menjadi password sementara dan semua sesi aktif pengguna diputus.</p>
                    <form method="POST" action="{{ route('admin.users.password.reset', $user) }}" onsubmit="return confirm('Reset password pengguna ini?')">
                        @csrf
                        <button type="submit" class="rounded-lg bg-rose-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-rose-700">Reset Password</button>
                    </form>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-6">
                    <h3 class="mb-3 text-sm font-semibold text-slate-900">Tautan Orang Tua &rarr; Mahasiswa</h3>
                    <ul class="mb-4 space-y-2">
                        @forelse($user->anak as $anak)
                            <li class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                <span>{{ $anak->nim }} &middot; {{ $anak->nama }}</span>
                                <form method="POST" action="{{ route('admin.users.orang-tua.destroy', [$user, $anak->pivot->id_relasi]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-600 hover:underline">Lepas</button>
                                </form>
                            </li>
                        @empty
                            <li class="text-sm text-slate-500">Belum ada mahasiswa tertaut.</li>
                        @endforelse
                    </ul>
                    <form method="POST" action="{{ route('admin.users.orang-tua.store', $user) }}" class="flex gap-2">
                        @csrf
                        <select name="nim" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Pilih mahasiswa...</option>
                            @foreach($mahasiswaList as $mhs)
                                <option value="{{ $mhs->nim }}">{{ $mhs->nim }} - {{ $mhs->nama }} ({{ $mhs->prodi?->nama_prodi }})</option>
                            @endforeach
                        </select>
                        <button type="submit" class="shrink-0 rounded-lg bg-slate-800 px-3 py-1.5 text-sm font-medium text-white hover:bg-slate-700">Tautkan</button>
                    </form>
                </div>
            </div>
        </div>

        <a href="{{ route('admin.users.index') }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali ke daftar pengguna</a>
    </div>
@endsection
