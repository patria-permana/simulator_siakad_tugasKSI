<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the application roles.
     */
    public function run(): void
    {
        $roles = [
            ['nama_role' => 'super_admin', 'deskripsi' => 'Administrator sistem dengan akses penuh.'],
            ['nama_role' => 'admin_akademik', 'deskripsi' => 'Mengelola kalender akademik, jadwal, nilai, tagihan, dan pengguna.'],
            ['nama_role' => 'admin_prodi', 'deskripsi' => 'Mengelola data akademik pada program studi tertentu.'],
            ['nama_role' => 'kaprodi', 'deskripsi' => 'Ketua program studi yang memverifikasi KRS dan menyusun CPL.'],
            ['nama_role' => 'ketua_jurusan', 'deskripsi' => 'Ketua jurusan dengan cakupan program studi.'],
            ['nama_role' => 'dosen', 'deskripsi' => 'Mengelola presensi, nilai, EdLink, dan CBT mata kuliah yang diampu.'],
            ['nama_role' => 'mahasiswa', 'deskripsi' => 'Mengakses KRS, KHS, presensi, EdLink, dan CBT.'],
            ['nama_role' => 'orang_tua', 'deskripsi' => 'Memantau perkembangan akademik anak.'],
            ['nama_role' => 'pimpinan', 'deskripsi' => 'Melihat statistik dan laporan kampus.'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['nama_role' => $role['nama_role']], ['deskripsi' => $role['deskripsi']]);
        }
    }
}
