<?php

namespace Database\Seeders;

use App\Enums\Hari;
use App\Enums\JenisJadwal;
use App\Enums\JenisKegiatanKalender;
use App\Enums\JenjangProdi;
use App\Enums\KategoriCpl;
use App\Enums\StatusAkun;
use App\Enums\StatusMahasiswa;
use App\Models\CplProdi;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\KalenderAkademik;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\OrangTuaMahasiswa;
use App\Models\Pengumuman;
use App\Models\ProgramStudi;
use App\Models\Role;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\Seeder;

class MasterSeeder extends Seeder
{
    /**
     * Seed master data and demo users.
     */
    public function run(): void
    {
        $roles = Role::query()->pluck('id_role', 'nama_role');

        $superAdmin = $this->buatUser('superadmin', 'superadmin@siakad.test', 'password');
        $this->beriRole($superAdmin, $roles['super_admin']);

        $adminAkademik = $this->buatUser('adminakademik', 'admin.akademik@siakad.test', 'password');
        $this->beriRole($adminAkademik, $roles['admin_akademik']);

        $pimpinan = $this->buatUser('pimpinan', 'pimpinan@siakad.test', 'password');
        $this->beriRole($pimpinan, $roles['pimpinan']);

        $semesterLalu = Semester::create([
            'kode_periode' => '20242',
            'nama_semester' => '2024/2025 Genap',
            'is_active' => false,
        ]);

        $semesterAktif = Semester::create([
            'kode_periode' => '20251',
            'nama_semester' => '2025/2026 Ganjil',
            'is_active' => true,
        ]);

        $prodiTi = ProgramStudi::create([
            'kode_prodi' => 'TI',
            'nama_prodi' => 'Teknologi Informasi',
            'jenjang' => JenjangProdi::D4,
        ]);

        $prodiSi = ProgramStudi::create([
            'kode_prodi' => 'SI',
            'nama_prodi' => 'Sistem Informasi',
            'jenjang' => JenjangProdi::D4,
        ]);

        $prodiMi = ProgramStudi::create([
            'kode_prodi' => 'MI',
            'nama_prodi' => 'Manajemen Informatika',
            'jenjang' => JenjangProdi::D3,
        ]);

        $ruang101 = Ruangan::create(['kode_ruang' => 'R101', 'nama_ruang' => 'Ruang Kuliah 101', 'gedung' => 'Gedung A', 'kapasitas' => 40]);
        $ruang102 = Ruangan::create(['kode_ruang' => 'R102', 'nama_ruang' => 'Ruang Kuliah 102', 'gedung' => 'Gedung A', 'kapasitas' => 40]);
        $lab1 = Ruangan::create(['kode_ruang' => 'LAB1', 'nama_ruang' => 'Laboratorium Komputer 1', 'gedung' => 'Gedung B', 'kapasitas' => 30]);

        $userDosen1 = $this->buatUser('dosen1', 'dosen1@siakad.test', 'password');
        $userDosen2 = $this->buatUser('dosen2', 'dosen2@siakad.test', 'password');
        $userDosen3 = $this->buatUser('dosen3', 'dosen3@siakad.test', 'password');
        $userKaprodiTi = $this->buatUser('kaprodi.ti', 'kaprodi.ti@siakad.test', 'password');
        $userKaprodiSi = $this->buatUser('kaprodi.si', 'kaprodi.si@siakad.test', 'password');

        $dosen1 = Dosen::create([
            'nidn' => '1001',
            'id_user' => $userKaprodiTi->id_user,
            'id_prodi' => $prodiTi->id_prodi,
            'nama' => 'Budi Santoso',
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'M.Kom',
            'email_kampus' => 'budi.santoso@siakad.test',
            'no_hp' => '081234567001',
        ]);
        $dosen2 = Dosen::create([
            'nidn' => '1002',
            'id_user' => $userDosen1->id_user,
            'id_prodi' => $prodiTi->id_prodi,
            'nama' => 'Siti Aminah',
            'gelar_belakang' => 'M.Kom',
            'email_kampus' => 'siti.aminah@siakad.test',
            'no_hp' => '081234567002',
        ]);
        $dosen3 = Dosen::create([
            'nidn' => '1003',
            'id_user' => $userKaprodiSi->id_user,
            'id_prodi' => $prodiSi->id_prodi,
            'nama' => 'Andi Wijaya',
            'gelar_belakang' => 'M.T',
            'email_kampus' => 'andi.wijaya@siakad.test',
            'no_hp' => '081234567003',
        ]);
        $dosen4 = Dosen::create([
            'nidn' => '1004',
            'id_user' => $userDosen2->id_user,
            'id_prodi' => $prodiMi->id_prodi,
            'nama' => 'Rina Kusuma',
            'gelar_belakang' => 'M.Kom',
            'email_kampus' => 'rina.kusuma@siakad.test',
            'no_hp' => '081234567004',
        ]);
        $dosen5 = Dosen::create([
            'nidn' => '1005',
            'id_user' => $userDosen3->id_user,
            'id_prodi' => $prodiTi->id_prodi,
            'nama' => 'Hendra Gunawan',
            'gelar_belakang' => 'M.Cs',
            'email_kampus' => 'hendra.gunawan@siakad.test',
            'no_hp' => '081234567005',
        ]);

        $prodiTi->update(['nidn_kaprodi' => $dosen1->nidn]);
        $prodiSi->update(['nidn_kaprodi' => $dosen3->nidn]);

        $this->beriRole($userKaprodiTi, $roles['kaprodi'], $prodiTi->id_prodi);
        $this->beriRole($userKaprodiTi, $roles['dosen']);
        $this->beriRole($userKaprodiSi, $roles['kaprodi'], $prodiSi->id_prodi);
        $this->beriRole($userKaprodiSi, $roles['dosen']);
        $this->beriRole($userDosen1, $roles['dosen']);
        $this->beriRole($userDosen2, $roles['dosen']);
        $this->beriRole($userDosen3, $roles['dosen']);

        $userAdminProdi = $this->buatUser('adminprodi', 'admin.prodi@siakad.test', 'password');
        $this->beriRole($userAdminProdi, $roles['admin_prodi'], $prodiTi->id_prodi);

        $kelasTi2023 = Kelas::create(['kode_kls' => 'TI-2023A', 'id_prodi' => $prodiTi->id_prodi, 'nama_kelas' => 'TI 2023 A', 'angkatan' => 2023]);
        $kelasTi2024 = Kelas::create(['kode_kls' => 'TI-2024A', 'id_prodi' => $prodiTi->id_prodi, 'nama_kelas' => 'TI 2024 A', 'angkatan' => 2024]);
        $kelasSi2024 = Kelas::create(['kode_kls' => 'SI-2024A', 'id_prodi' => $prodiSi->id_prodi, 'nama_kelas' => 'SI 2024 A', 'angkatan' => 2024]);
        $kelasMi2024 = Kelas::create(['kode_kls' => 'MI-2024A', 'id_prodi' => $prodiMi->id_prodi, 'nama_kelas' => 'MI 2024 A', 'angkatan' => 2024]);

        $mkPd = MataKuliah::create(['kode_mk' => 'TI101', 'id_prodi' => $prodiTi->id_prodi, 'nama_mk' => 'Pemrograman Dasar', 'sks' => 4, 'semester_kurikulum' => 1]);
        $mkSd = MataKuliah::create(['kode_mk' => 'TI201', 'id_prodi' => $prodiTi->id_prodi, 'nama_mk' => 'Struktur Data', 'sks' => 3, 'semester_kurikulum' => 3]);
        $mkBd = MataKuliah::create(['kode_mk' => 'TI301', 'id_prodi' => $prodiTi->id_prodi, 'nama_mk' => 'Basis Data', 'sks' => 3, 'semester_kurikulum' => 4]);
        $mkWeb = MataKuliah::create(['kode_mk' => 'TI401', 'id_prodi' => $prodiTi->id_prodi, 'nama_mk' => 'Pemrograman Web', 'sks' => 3, 'semester_kurikulum' => 5]);
        $mkSim = MataKuliah::create(['kode_mk' => 'SI201', 'id_prodi' => $prodiSi->id_prodi, 'nama_mk' => 'Sistem Informasi Manajemen', 'sks' => 3, 'semester_kurikulum' => 3]);
        $mkApb = MataKuliah::create(['kode_mk' => 'SI301', 'id_prodi' => $prodiSi->id_prodi, 'nama_mk' => 'Analisis Proses Bisnis', 'sks' => 3, 'semester_kurikulum' => 5]);
        $mkAbd = MataKuliah::create(['kode_mk' => 'MI201', 'id_prodi' => $prodiMi->id_prodi, 'nama_mk' => 'Administrasi Basis Data', 'sks' => 3, 'semester_kurikulum' => 3]);

        $this->buatMahasiswa('mhs1', 'mahasiswa1@siakad.test', '2301001', 'Ahmad Fauzi', $prodiTi, $kelasTi2023, 2023, $roles['mahasiswa']);
        $this->buatMahasiswa('mhs2', 'mahasiswa2@siakad.test', '2401002', 'Dewi Lestari', $prodiTi, $kelasTi2024, 2024, $roles['mahasiswa']);
        $this->buatMahasiswa('mhs3', 'mahasiswa3@siakad.test', '2402003', 'Rizky Pratama', $prodiSi, $kelasSi2024, 2024, $roles['mahasiswa']);
        $this->buatMahasiswa('mhs4', 'mahasiswa4@siakad.test', '2403004', 'Putri Maharani', $prodiMi, $kelasMi2024, 2024, $roles['mahasiswa']);

        $userLulus = $this->buatUser('lulusan', 'lulusan@siakad.test', 'password', StatusAkun::Lulus);
        Mahasiswa::create([
            'nim' => '2101001',
            'id_user' => $userLulus->id_user,
            'id_prodi' => $prodiTi->id_prodi,
            'kode_kls' => $kelasTi2023->kode_kls,
            'nama' => 'Bagus Lulus',
            'angkatan' => 2021,
            'status_mhs' => StatusMahasiswa::Lulus,
        ]);
        $this->beriRole($userLulus, $roles['mahasiswa']);

        $userOrtu = $this->buatUser('orangtua', 'orangtua@siakad.test', 'password');
        $this->beriRole($userOrtu, $roles['orang_tua']);
        OrangTuaMahasiswa::create(['id_user' => $userOrtu->id_user, 'nim' => '2301001']);

        $jadwalSd = Jadwal::create([
            'kode_mk' => $mkSd->kode_mk,
            'nidn' => $dosen1->nidn,
            'kode_kls' => $kelasTi2023->kode_kls,
            'id_semester' => $semesterAktif->id_semester,
            'id_ruang' => $ruang101->id_ruang,
            'hari' => Hari::Senin,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:30:00',
            'jenis' => JenisJadwal::Teori,
        ]);
        $jadwalBd = Jadwal::create([
            'kode_mk' => $mkBd->kode_mk,
            'nidn' => $dosen2->nidn,
            'kode_kls' => $kelasTi2023->kode_kls,
            'id_semester' => $semesterAktif->id_semester,
            'id_ruang' => $ruang102->id_ruang,
            'hari' => Hari::Selasa,
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:30:00',
            'jenis' => JenisJadwal::Teori,
        ]);
        Jadwal::create([
            'kode_mk' => $mkWeb->kode_mk,
            'nidn' => $dosen1->nidn,
            'kode_kls' => $kelasTi2023->kode_kls,
            'id_semester' => $semesterAktif->id_semester,
            'id_ruang' => $lab1->id_ruang,
            'hari' => Hari::Rabu,
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '15:30:00',
            'jenis' => JenisJadwal::Praktikum,
        ]);
        Jadwal::create([
            'kode_mk' => $mkSim->kode_mk,
            'nidn' => $dosen3->nidn,
            'kode_kls' => $kelasSi2024->kode_kls,
            'id_semester' => $semesterAktif->id_semester,
            'id_ruang' => $ruang101->id_ruang,
            'hari' => Hari::Senin,
            'jam_mulai' => '10:45:00',
            'jam_selesai' => '13:15:00',
            'jenis' => JenisJadwal::Teori,
        ]);
        Jadwal::create([
            'kode_mk' => $mkAbd->kode_mk,
            'nidn' => $dosen4->nidn,
            'kode_kls' => $kelasMi2024->kode_kls,
            'id_semester' => $semesterAktif->id_semester,
            'id_ruang' => $ruang102->id_ruang,
            'hari' => Hari::Selasa,
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '15:00:00',
            'jenis' => JenisJadwal::Teori,
        ]);
        Jadwal::create([
            'kode_mk' => $mkApb->kode_mk,
            'nidn' => $dosen3->nidn,
            'kode_kls' => $kelasSi2024->kode_kls,
            'id_semester' => $semesterAktif->id_semester,
            'id_ruang' => $ruang102->id_ruang,
            'hari' => Hari::Kamis,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:30:00',
            'jenis' => JenisJadwal::Teori,
        ]);

        $jadwalPdLalu = Jadwal::create([
            'kode_mk' => $mkPd->kode_mk,
            'nidn' => $dosen5->nidn,
            'kode_kls' => $kelasTi2023->kode_kls,
            'id_semester' => $semesterLalu->id_semester,
            'id_ruang' => $ruang101->id_ruang,
            'hari' => Hari::Senin,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:30:00',
            'jenis' => JenisJadwal::Teori,
        ]);

        $now = now();

        KalenderAkademik::create([
            'id_semester' => $semesterAktif->id_semester,
            'nama_kegiatan' => 'Pengisian KRS Semester Ganjil',
            'tanggal_mulai' => $now->copy()->subDays(7),
            'tanggal_selesai' => $now->copy()->addDays(7),
            'jenis_kegiatan' => JenisKegiatanKalender::Krs,
        ]);
        KalenderAkademik::create([
            'id_semester' => $semesterAktif->id_semester,
            'nama_kegiatan' => 'Perkuliahan Semester Ganjil',
            'tanggal_mulai' => $now->copy()->subDays(14),
            'tanggal_selesai' => $now->copy()->addDays(70),
            'jenis_kegiatan' => JenisKegiatanKalender::Perkuliahan,
        ]);
        KalenderAkademik::create([
            'id_semester' => $semesterAktif->id_semester,
            'nama_kegiatan' => 'Ujian Tengah Semester',
            'tanggal_mulai' => $now->copy()->addDays(21),
            'tanggal_selesai' => $now->copy()->addDays(28),
            'jenis_kegiatan' => JenisKegiatanKalender::Uts,
        ]);
        KalenderAkademik::create([
            'id_semester' => $semesterAktif->id_semester,
            'nama_kegiatan' => 'Ujian Akhir Semester',
            'tanggal_mulai' => $now->copy()->addDays(70),
            'tanggal_selesai' => $now->copy()->addDays(77),
            'jenis_kegiatan' => JenisKegiatanKalender::Uas,
        ]);
        KalenderAkademik::create([
            'id_semester' => $semesterAktif->id_semester,
            'nama_kegiatan' => 'Input Nilai Semester Ganjil',
            'tanggal_mulai' => $now->copy()->subDays(7),
            'tanggal_selesai' => $now->copy()->addDays(7),
            'jenis_kegiatan' => JenisKegiatanKalender::InputNilai,
        ]);
        KalenderAkademik::create([
            'id_semester' => $semesterAktif->id_semester,
            'nama_kegiatan' => 'Yudisium Periode Ganjil',
            'tanggal_mulai' => $now->copy()->addDays(85),
            'tanggal_selesai' => $now->copy()->addDays(86),
            'jenis_kegiatan' => JenisKegiatanKalender::Yudisium,
        ]);

        KalenderAkademik::create([
            'id_semester' => $semesterLalu->id_semester,
            'nama_kegiatan' => 'Input Nilai Semester Genap',
            'tanggal_mulai' => $now->copy()->subDays(180),
            'tanggal_selesai' => $now->copy()->subDays(150),
            'jenis_kegiatan' => JenisKegiatanKalender::InputNilai,
        ]);

        CplProdi::create([
            'id_prodi' => $prodiTi->id_prodi,
            'kode_cpl' => 'CPL-01',
            'deskripsi' => 'Mampu menerapkan konsep dasar ilmu komputer dan pemrograman untuk menyelesaikan masalah.',
            'kategori' => KategoriCpl::Pengetahuan,
        ]);
        CplProdi::create([
            'id_prodi' => $prodiTi->id_prodi,
            'kode_cpl' => 'CPL-02',
            'deskripsi' => 'Mampu merancang dan membangun aplikasi perangkat lunak secara berkelompok.',
            'kategori' => KategoriCpl::KeterampilanKhusus,
        ]);
        CplProdi::create([
            'id_prodi' => $prodiSi->id_prodi,
            'kode_cpl' => 'CPL-01',
            'deskripsi' => 'Mampu menganalisis kebutuhan organisasi dan merancang solusi sistem informasi.',
            'kategori' => KategoriCpl::KeterampilanUmum,
        ]);

        Pengumuman::create([
            'judul' => 'Selamat Datang di SIAKAD',
            'isi' => 'Pastikan data akademik dan tagihan Anda selalu diperiksa melalui portal SIAKAD.',
            'target_role' => 'Semua',
            'id_user_pembuat' => $superAdmin->id_user,
        ]);
        Pengumuman::create([
            'judul' => 'Jadwal Input Nilai Dibuka',
            'isi' => 'Dosen dapat menginput nilai pada masa input nilai sesuai kalender akademik.',
            'target_role' => 'dosen',
            'id_user_pembuat' => $adminAkademik->id_user,
        ]);

        TagihanMahasiswa::create([
            'nim' => '2301001',
            'id_semester' => $semesterAktif->id_semester,
            'jenis_tagihan' => 'UKT Semester Ganjil',
            'nominal' => 3500000,
            'status_bayar' => 'Lunas',
            'tanggal_bayar' => $now->copy()->subDays(5),
        ]);
        TagihanMahasiswa::create([
            'nim' => '2401002',
            'id_semester' => $semesterAktif->id_semester,
            'jenis_tagihan' => 'UKT Semester Ganjil',
            'nominal' => 3500000,
            'status_bayar' => 'Belum Bayar',
        ]);
        TagihanMahasiswa::create([
            'nim' => '2402003',
            'id_semester' => $semesterAktif->id_semester,
            'jenis_tagihan' => 'UKT Semester Ganjil',
            'nominal' => 3200000,
            'status_bayar' => 'Belum Bayar',
        ]);

        // Simpan referensi jadwal untuk DemoSeeder melalui properti statis sederhana.
        DemoSeeder::$jadwalSd = $jadwalSd;
        DemoSeeder::$jadwalBd = $jadwalBd;
        DemoSeeder::$jadwalPdLalu = $jadwalPdLalu;
        DemoSeeder::$semesterAktif = $semesterAktif;
        DemoSeeder::$semesterLalu = $semesterLalu;
        DemoSeeder::$userAdmin = $adminAkademik;
    }

    private function buatUser(string $username, string $email, string $password, StatusAkun $status = StatusAkun::Aktif): User
    {
        $user = User::create([
            'username' => $username,
            'email' => $email,
            'password_hash' => $password,
            'status_akun' => $status,
        ]);

        if ($status === StatusAkun::Aktif) {
            $user->update(['last_otp_verified_at' => now()]);
        }

        return $user;
    }

    private function beriRole(User $user, int $idRole, ?int $idProdi = null): void
    {
        UserRole::updateOrCreate(
            [
                'id_user' => $user->id_user,
                'id_role' => $idRole,
                'id_prodi' => $idProdi,
            ],
            ['is_active' => true]
        );
    }

    private function buatMahasiswa(
        string $username,
        string $email,
        string $nim,
        string $nama,
        ProgramStudi $prodi,
        Kelas $kelas,
        int $angkatan,
        int $idRoleMahasiswa,
    ): Mahasiswa {
        $user = $this->buatUser($username, $email, 'password');

        $mahasiswa = Mahasiswa::create([
            'nim' => $nim,
            'id_user' => $user->id_user,
            'id_prodi' => $prodi->id_prodi,
            'kode_kls' => $kelas->kode_kls,
            'nama' => $nama,
            'angkatan' => $angkatan,
            'status_mhs' => StatusMahasiswa::Aktif,
        ]);

        $this->beriRole($user, $idRoleMahasiswa);

        return $mahasiswa;
    }
}
