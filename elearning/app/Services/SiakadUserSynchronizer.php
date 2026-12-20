<?php

namespace App\Services;

use App\Models\User;

class SiakadUserSynchronizer
{
    /**
     * Sinkronkan profil pengguna SIAKAD ke tabel users lokal E-Learning.
     *
     * @param  array<string, mixed>  $data
     */
    public function sync(array $data): User
    {
        return User::query()->updateOrCreate(
            ['siakad_user_id' => (int) $data['id_user']],
            [
                'username' => (string) $data['username'],
                'email' => (string) $data['email'],
                'nama' => (string) ($data['nama'] ?? $data['username']),
                'roles' => array_values($data['roles'] ?? []),
                'nim' => $data['mahasiswa']['nim'] ?? null,
                'nidn' => $data['dosen']['nidn'] ?? null,
                'prodi_nama' => $data['mahasiswa']['prodi']['nama_prodi']
                    ?? $data['dosen']['prodi']['nama_prodi']
                    ?? null,
                'status_akun' => (string) ($data['status_akun'] ?? 'aktif'),
                'last_synced_at' => now(),
            ],
        );
    }
}
