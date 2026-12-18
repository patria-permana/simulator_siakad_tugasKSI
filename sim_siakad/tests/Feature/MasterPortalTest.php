<?php

use App\Enums\JenisKegiatanKalender;
use App\Enums\KategoriCpl;
use App\Enums\StatusAccKrs;
use App\Enums\StatusBayar;
use App\Enums\StatusKehadiran;
use App\Enums\StatusMahasiswa;
use App\Models\AuditLog;
use App\Models\CplProdi;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\KalenderAkademik;
use App\Models\Kelas;
use App\Models\Khs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\OrangTuaMahasiswa;
use App\Models\Pengumuman;
use App\Models\Presensi;
use App\Models\ProgramStudi;
use App\Models\Role;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use App\Models\UserRole;

test('admin akademik mengelola prodi, ruangan, dan kalender akademik dengan validasi', function () {
    $admin = buatUserDenganRole('admin_akademik');
    $prodi = buatProdi();
    $dosen = buatDosen($prodi);
    $semester = buatSemester(true);

    $this->loginSebagai($admin);

    // Program studi: buat, validasi duplikat, ubah, hapus kosong, dan tolak hapus bila punya relasi.
    $this->get(route('master.prodi.index'))->assertOk();

    $this->post(route('master.prodi.store'), [
        'kode_prodi' => 'TI-BARU',
        'nama_prodi' => 'Teknik Informatika Baru',
        'jenjang' => 'S1',
        'nidn_kaprodi' => $dosen->nidn,
    ])->assertRedirect(route('master.prodi.index'));

    $prodiBaru = ProgramStudi::where('kode_prodi', 'TI-BARU')->first();
    expect($prodiBaru)->not->toBeNull();
    expect($prodiBaru->nama_prodi)->toBe('Teknik Informatika Baru');
    expect(AuditLog::where('aksi', 'prodi_dibuat')->exists())->toBeTrue();

    $this->from(route('master.prodi.create'))
        ->post(route('master.prodi.store'), [
            'kode_prodi' => 'TI-BARU',
            'nama_prodi' => 'Duplikat',
            'jenjang' => 'S1',
        ])
        ->assertSessionHasErrors('kode_prodi');

    $this->put(route('master.prodi.update', $prodiBaru), [
        'kode_prodi' => 'TI-BARU',
        'nama_prodi' => 'Teknik Informatika Diperbarui',
        'jenjang' => 'S1',
        'nidn_kaprodi' => $dosen->nidn,
    ])->assertRedirect(route('master.prodi.index'));

    expect($prodiBaru->fresh()->nama_prodi)->toBe('Teknik Informatika Diperbarui');
    expect(AuditLog::where('aksi', 'prodi_diperbarui')->exists())->toBeTrue();

    $this->delete(route('master.prodi.destroy', $prodiBaru))->assertRedirect(route('master.prodi.index'));
    expect(ProgramStudi::find($prodiBaru->id_prodi))->toBeNull();
    expect(AuditLog::where('aksi', 'prodi_dihapus')->exists())->toBeTrue();

    buatMahasiswa($prodi);
    $this->from(route('master.prodi.index'))
        ->delete(route('master.prodi.destroy', $prodi))
        ->assertSessionHasErrors('prodi');
    expect(ProgramStudi::find($prodi->id_prodi))->not->toBeNull();

    // Ruangan: buat, ubah, hapus, dan tolak hapus jika dipakai jadwal.
    $this->post(route('master.ruangan.store'), [
        'kode_ruang' => 'R-BARU',
        'nama_ruang' => 'Ruang Baru',
        'gedung' => 'Gedung B',
        'kapasitas' => 40,
    ])->assertRedirect(route('master.ruangan.index'));

    $ruangan = Ruangan::where('kode_ruang', 'R-BARU')->first();
    expect($ruangan)->not->toBeNull();
    expect($ruangan->kapasitas)->toBe(40);
    expect(AuditLog::where('aksi', 'ruangan_dibuat')->exists())->toBeTrue();

    $this->from(route('master.ruangan.create'))
        ->post(route('master.ruangan.store'), [
            'kode_ruang' => 'R-BARU',
            'nama_ruang' => 'Duplikat',
            'kapasitas' => 10,
        ])
        ->assertSessionHasErrors('kode_ruang');

    $this->put(route('master.ruangan.update', $ruangan), [
        'kode_ruang' => 'R-BARU',
        'nama_ruang' => 'Ruang Baru Diperbarui',
        'gedung' => 'Gedung C',
        'kapasitas' => 50,
    ])->assertRedirect(route('master.ruangan.index'));

    expect($ruangan->fresh()->nama_ruang)->toBe('Ruang Baru Diperbarui');
    expect(AuditLog::where('aksi', 'ruangan_diperbarui')->exists())->toBeTrue();

    $kelas = buatKelas($prodi);
    $mk = buatMataKuliah($prodi);
    $ruanganDipakai = buatRuangan();
    buatJadwal($mk, $dosen, $kelas, $semester, $ruanganDipakai);

    $this->from(route('master.ruangan.index'))
        ->delete(route('master.ruangan.destroy', $ruanganDipakai))
        ->assertSessionHasErrors('ruangan');
    expect(Ruangan::find($ruanganDipakai->id_ruang))->not->toBeNull();

    $this->delete(route('master.ruangan.destroy', $ruangan))->assertRedirect(route('master.ruangan.index'));
    expect(Ruangan::find($ruangan->id_ruang))->toBeNull();
    expect(AuditLog::where('aksi', 'ruangan_dihapus')->exists())->toBeTrue();

    // Kalender akademik: buat dan validasi rentang tanggal.
    $this->post(route('akademik.kalender.store'), [
        'id_semester' => $semester->id_semester,
        'nama_kegiatan' => 'Ujian Tengah Semester',
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->addDays(5)->toDateString(),
        'jenis_kegiatan' => JenisKegiatanKalender::Uts->value,
    ])->assertRedirect(route('akademik.kalender.index'));

    $kalender = KalenderAkademik::where('nama_kegiatan', 'Ujian Tengah Semester')->first();
    expect($kalender)->not->toBeNull();
    expect(AuditLog::where('aksi', 'kalender_dibuat')->exists())->toBeTrue();

    $this->from(route('akademik.kalender.create'))
        ->post(route('akademik.kalender.store'), [
            'id_semester' => $semester->id_semester,
            'nama_kegiatan' => 'Rentang terbalik',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->toDateString(),
            'jenis_kegiatan' => JenisKegiatanKalender::Krs->value,
        ])
        ->assertSessionHasErrors('tanggal_selesai');

    $this->put(route('akademik.kalender.update', $kalender), [
        'id_semester' => $semester->id_semester,
        'nama_kegiatan' => 'UTS Diperbarui',
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->addDays(7)->toDateString(),
        'jenis_kegiatan' => JenisKegiatanKalender::Uts->value,
    ])->assertRedirect(route('akademik.kalender.index'));
    expect($kalender->fresh()->nama_kegiatan)->toBe('UTS Diperbarui');

    $this->delete(route('akademik.kalender.destroy', $kalender))->assertRedirect(route('akademik.kalender.index'));
    expect(KalenderAkademik::find($kalender->id_kalender))->toBeNull();
    expect(AuditLog::where('aksi', 'kalender_dihapus')->exists())->toBeTrue();

    // Mahasiswa tidak boleh mengelola kalender.
    $this->post(route('logout'));
    $mahasiswa = buatMahasiswa($prodi);
    $this->loginSebagai($mahasiswa->user);
    $this->get(route('akademik.kalender.create'))->assertForbidden();
    $this->post(route('akademik.kalender.store'), [
        'id_semester' => $semester->id_semester,
        'nama_kegiatan' => 'Tidak boleh',
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->addDay()->toDateString(),
        'jenis_kegiatan' => JenisKegiatanKalender::Krs->value,
    ])->assertForbidden();
});

test('semester hanya memiliki satu aktif dan tidak dapat dihapus bila aktif atau punya relasi', function () {
    $admin = buatUserDenganRole('admin_akademik');
    $semesterLama = buatSemester(true);
    $semesterBaru = buatSemester(false);

    $this->loginSebagai($admin);

    $this->get(route('master.semester.index'))->assertOk();

    $this->post(route('master.semester.store'), [
        'kode_periode' => '20253',
        'nama_semester' => 'Semester Baru',
    ])->assertRedirect(route('master.semester.index'));

    $semesterDibuat = Semester::where('kode_periode', '20253')->first();
    expect($semesterDibuat)->not->toBeNull();
    expect($semesterDibuat->is_active)->toBeFalse();
    expect(AuditLog::where('aksi', 'semester_dibuat')->exists())->toBeTrue();

    $this->from(route('master.semester.create'))
        ->post(route('master.semester.store'), [
            'kode_periode' => '20253',
            'nama_semester' => 'Duplikat',
        ])
        ->assertSessionHasErrors('kode_periode');

    // Aktivasi memindahkan status aktif hanya ke satu semester.
    $this->post(route('master.semester.activate', $semesterBaru))->assertRedirect(route('master.semester.index'));
    expect($semesterBaru->fresh()->is_active)->toBeTrue();
    expect($semesterLama->fresh()->is_active)->toBeFalse();
    expect(Semester::where('is_active', true)->count())->toBe(1);
    expect(AuditLog::where('aksi', 'semester_diaktifkan')->exists())->toBeTrue();

    $this->put(route('master.semester.update', $semesterBaru), [
        'kode_periode' => $semesterBaru->kode_periode,
        'nama_semester' => 'Semester Baru Diperbarui',
    ])->assertRedirect(route('master.semester.index'));
    expect($semesterBaru->fresh()->nama_semester)->toBe('Semester Baru Diperbarui');
    expect($semesterBaru->fresh()->is_active)->toBeTrue();

    // Semester aktif tidak dapat dihapus.
    $this->from(route('master.semester.index'))
        ->delete(route('master.semester.destroy', $semesterBaru))
        ->assertSessionHasErrors('semester');
    expect(Semester::find($semesterBaru->id_semester))->not->toBeNull();

    // Semester dengan jadwal tidak dapat dihapus.
    $prodi = buatProdi();
    $kelas = buatKelas($prodi);
    $dosen = buatDosen($prodi);
    $ruang = buatRuangan();
    $mk = buatMataKuliah($prodi);
    buatJadwal($mk, $dosen, $kelas, $semesterLama, $ruang);

    $this->from(route('master.semester.index'))
        ->delete(route('master.semester.destroy', $semesterLama))
        ->assertSessionHasErrors('semester');
    expect(Semester::find($semesterLama->id_semester))->not->toBeNull();

    // Semester kosong non-aktif dapat dihapus.
    $this->delete(route('master.semester.destroy', $semesterDibuat))->assertRedirect(route('master.semester.index'));
    expect(Semester::find($semesterDibuat->id_semester))->toBeNull();
    expect(AuditLog::where('aksi', 'semester_dihapus')->exists())->toBeTrue();
});

test('admin prodi terbatas pada prodi sendiri saat mengelola kelas dan mata kuliah', function () {
    $prodiA = buatProdi();
    $prodiB = buatProdi();
    $adminProdi = buatUserDenganRole('admin_prodi', $prodiA->id_prodi);

    $kelasB = buatKelas($prodiB);
    $mkB = buatMataKuliah($prodiB);

    $this->loginSebagai($adminProdi);

    $this->post(route('master.kelas.store'), [
        'kode_kls' => 'KLS-A1',
        'id_prodi' => $prodiA->id_prodi,
        'nama_kelas' => 'Kelas A1',
        'angkatan' => 2024,
    ])->assertRedirect(route('master.kelas.index'));

    $kelasA = Kelas::where('kode_kls', 'KLS-A1')->first();
    expect($kelasA)->not->toBeNull();
    expect(AuditLog::where('aksi', 'kelas_dibuat')->exists())->toBeTrue();

    $this->post(route('master.kelas.store'), [
        'kode_kls' => 'KLS-B1',
        'id_prodi' => $prodiB->id_prodi,
        'nama_kelas' => 'Kelas B1',
        'angkatan' => 2024,
    ])->assertForbidden();

    $this->get(route('master.kelas.edit', $kelasB))->assertForbidden();
    $this->delete(route('master.kelas.destroy', $kelasB))->assertForbidden();

    $this->get(route('master.kelas.index'))
        ->assertOk()
        ->assertSee('KLS-A1')
        ->assertDontSee($kelasB->kode_kls);

    $this->post(route('master.mata-kuliah.store'), [
        'kode_mk' => 'MKA1',
        'id_prodi' => $prodiA->id_prodi,
        'nama_mk' => 'Mata Kuliah A1',
        'sks' => 3,
        'semester_kurikulum' => 1,
    ])->assertRedirect(route('master.mata-kuliah.index'));

    $mkA = MataKuliah::where('kode_mk', 'MKA1')->first();
    expect($mkA)->not->toBeNull();
    expect(AuditLog::where('aksi', 'mata_kuliah_dibuat')->exists())->toBeTrue();

    $this->post(route('master.mata-kuliah.store'), [
        'kode_mk' => 'MKB1',
        'id_prodi' => $prodiB->id_prodi,
        'nama_mk' => 'Mata Kuliah B1',
        'sks' => 3,
        'semester_kurikulum' => 1,
    ])->assertForbidden();

    $this->get(route('master.mata-kuliah.edit', $mkB))->assertForbidden();
    $this->delete(route('master.mata-kuliah.destroy', $mkB))->assertForbidden();

    $this->get(route('master.mata-kuliah.index'))
        ->assertOk()
        ->assertSee('MKA1')
        ->assertDontSee($mkB->kode_mk);

    $this->put(route('master.mata-kuliah.update', $mkA), [
        'kode_mk' => 'MKA1',
        'id_prodi' => $prodiA->id_prodi,
        'nama_mk' => 'Mata Kuliah A1 Diperbarui',
        'sks' => 4,
        'semester_kurikulum' => 2,
    ])->assertRedirect(route('master.mata-kuliah.index'));
    expect($mkA->fresh()->nama_mk)->toBe('Mata Kuliah A1 Diperbarui');
    expect($mkA->fresh()->sks)->toBe(4);
});

test('admin akademik membuat akun mahasiswa dan dosen melalui master data', function () {
    buatRole('mahasiswa');
    buatRole('dosen');

    $prodi = buatProdi();
    $kelas = buatKelas($prodi);
    $admin = buatUserDenganRole('admin_akademik');

    $this->loginSebagai($admin);

    $this->post(route('master.mahasiswa.store'), [
        'nim' => '2501001',
        'id_prodi' => $prodi->id_prodi,
        'kode_kls' => $kelas->kode_kls,
        'nama' => 'Mahasiswa Baru',
        'angkatan' => 2025,
        'status_mhs' => StatusMahasiswa::Aktif->value,
        'email' => 'mhs.baru@siakad.test',
        'username' => 'mhsbaru',
        'password' => 'rahasia123',
    ])->assertRedirect(route('master.mahasiswa.index'));

    $mahasiswa = Mahasiswa::with('user')->find('2501001');
    expect($mahasiswa)->not->toBeNull();
    expect($mahasiswa->nama)->toBe('Mahasiswa Baru');
    expect($mahasiswa->user)->not->toBeNull();
    expect($mahasiswa->user->email)->toBe('mhs.baru@siakad.test');
    expect($mahasiswa->user->hasRole('mahasiswa'))->toBeTrue();
    expect(AuditLog::where('aksi', 'mahasiswa_dibuat')->exists())->toBeTrue();

    $this->from(route('master.mahasiswa.create'))
        ->post(route('master.mahasiswa.store'), [
            'nim' => '2501001',
            'id_prodi' => $prodi->id_prodi,
            'nama' => 'Duplikat NIM',
            'angkatan' => 2025,
            'status_mhs' => StatusMahasiswa::Aktif->value,
            'email' => 'mhs.duplikat@siakad.test',
            'username' => 'mhsduplikat',
            'password' => 'rahasia123',
        ])
        ->assertSessionHasErrors('nim');

    $this->from(route('master.mahasiswa.create'))
        ->post(route('master.mahasiswa.store'), [
            'nim' => '2501002',
            'id_prodi' => $prodi->id_prodi,
            'nama' => 'Password Pendek',
            'angkatan' => 2025,
            'status_mhs' => StatusMahasiswa::Aktif->value,
            'email' => 'mhs.pendek@siakad.test',
            'username' => 'mhspendek',
            'password' => '123',
        ])
        ->assertSessionHasErrors('password');

    $this->put(route('master.mahasiswa.update', $mahasiswa), [
        'nim' => '2501001',
        'id_prodi' => $prodi->id_prodi,
        'kode_kls' => $kelas->kode_kls,
        'nama' => 'Mahasiswa Baru Diperbarui',
        'angkatan' => 2025,
        'status_mhs' => StatusMahasiswa::Aktif->value,
        'email' => 'mhs.baru@siakad.test',
        'username' => 'mhsbaru',
    ])->assertRedirect(route('master.mahasiswa.index'));

    expect($mahasiswa->fresh()->nama)->toBe('Mahasiswa Baru Diperbarui');
    expect(AuditLog::where('aksi', 'mahasiswa_diperbarui')->exists())->toBeTrue();

    $idUserMahasiswa = $mahasiswa->user->id_user;
    $this->delete(route('master.mahasiswa.destroy', $mahasiswa))->assertRedirect(route('master.mahasiswa.index'));
    expect(Mahasiswa::find('2501001'))->toBeNull();
    expect(User::find($idUserMahasiswa))->toBeNull();
    expect(AuditLog::where('aksi', 'mahasiswa_dihapus')->exists())->toBeTrue();

    // Dosen: buat akun, ubah, tolak hapus bila punya jadwal, lalu hapus dosen tanpa jadwal.
    $this->post(route('master.dosen.store'), [
        'nidn' => '99001',
        'id_prodi' => $prodi->id_prodi,
        'nama' => 'Dr. Baru',
        'gelar_depan' => 'Dr.',
        'gelar_belakang' => 'M.Kom',
        'email_kampus' => 'dosen.baru@kampus.test',
        'no_hp' => '081234567890',
        'email' => 'dosen.baru@siakad.test',
        'username' => 'dosenbaru',
        'password' => 'rahasia123',
    ])->assertRedirect(route('master.dosen.index'));

    $dosen = Dosen::with('user')->find('99001');
    expect($dosen)->not->toBeNull();
    expect($dosen->nama)->toBe('Dr. Baru');
    expect($dosen->user->hasRole('dosen'))->toBeTrue();
    expect(AuditLog::where('aksi', 'dosen_dibuat')->exists())->toBeTrue();

    $this->put(route('master.dosen.update', $dosen), [
        'nidn' => '99001',
        'id_prodi' => $prodi->id_prodi,
        'nama' => 'Dr. Baru Diperbarui',
        'gelar_depan' => 'Dr.',
        'gelar_belakang' => 'M.Kom',
        'email_kampus' => 'dosen.baru@kampus.test',
        'no_hp' => '081234567890',
        'email' => 'dosen.baru@siakad.test',
        'username' => 'dosenbaru',
    ])->assertRedirect(route('master.dosen.index'));

    expect($dosen->fresh()->nama)->toBe('Dr. Baru Diperbarui');
    expect(AuditLog::where('aksi', 'dosen_diperbarui')->exists())->toBeTrue();

    $semester = buatSemester(true);
    $ruang = buatRuangan();
    $mk = buatMataKuliah($prodi);
    buatJadwal($mk, $dosen, $kelas, $semester, $ruang);

    $this->from(route('master.dosen.index'))
        ->delete(route('master.dosen.destroy', $dosen))
        ->assertSessionHasErrors('dosen');
    expect(Dosen::find('99001'))->not->toBeNull();

    $dosenKedua = buatDosen($prodi);
    $this->delete(route('master.dosen.destroy', $dosenKedua))->assertRedirect(route('master.dosen.index'));
    expect(Dosen::find($dosenKedua->nidn))->toBeNull();
    expect(AuditLog::where('aksi', 'dosen_dihapus')->exists())->toBeTrue();

    $roleDosen = Role::where('nama_role', 'dosen')->first();
    $relasiRole = UserRole::where('id_user', $dosenKedua->id_user)->where('id_role', $roleDosen->id_role)->first();
    expect($relasiRole->is_active)->toBeFalse();
});

test('CPL prodi dikelola sesuai cakupan prodi', function () {
    $prodiA = buatProdi();
    $prodiB = buatProdi();
    $adminProdiA = buatUserDenganRole('admin_prodi', $prodiA->id_prodi);

    $cplB = CplProdi::create([
        'id_prodi' => $prodiB->id_prodi,
        'kode_cpl' => 'CPL-B1',
        'deskripsi' => 'CPL milik prodi B',
        'kategori' => KategoriCpl::Sikap,
    ]);

    $this->loginSebagai($adminProdiA);

    $this->post(route('akademik.cpl.store'), [
        'id_prodi' => $prodiA->id_prodi,
        'kode_cpl' => 'CPL-A1',
        'deskripsi' => 'CPL milik prodi A',
        'kategori' => KategoriCpl::Pengetahuan->value,
    ])->assertRedirect(route('akademik.cpl.index'));

    $cplA = CplProdi::where('id_prodi', $prodiA->id_prodi)->where('kode_cpl', 'CPL-A1')->first();
    expect($cplA)->not->toBeNull();
    expect($cplA->kategori)->toBe(KategoriCpl::Pengetahuan);
    expect(AuditLog::where('aksi', 'cpl_dibuat')->exists())->toBeTrue();

    $this->from(route('akademik.cpl.create'))
        ->post(route('akademik.cpl.store'), [
            'id_prodi' => $prodiB->id_prodi,
            'kode_cpl' => 'CPL-B2',
            'deskripsi' => 'Tidak boleh',
            'kategori' => KategoriCpl::Sikap->value,
        ])
        ->assertForbidden();

    $this->from(route('akademik.cpl.create'))
        ->post(route('akademik.cpl.store'), [
            'id_prodi' => $prodiA->id_prodi,
            'kode_cpl' => 'CPL-A1',
            'deskripsi' => 'Duplikat',
            'kategori' => KategoriCpl::Sikap->value,
        ])
        ->assertSessionHasErrors('kode_cpl');

    $this->get(route('akademik.cpl.index'))
        ->assertOk()
        ->assertSee('CPL-A1')
        ->assertDontSee('CPL-B1');

    $this->get(route('akademik.cpl.edit', $cplB))->assertForbidden();
    $this->delete(route('akademik.cpl.destroy', $cplB))->assertForbidden();

    $this->put(route('akademik.cpl.update', $cplA), [
        'id_prodi' => $prodiA->id_prodi,
        'kode_cpl' => 'CPL-A1',
        'deskripsi' => 'CPL prodi A diperbarui',
        'kategori' => KategoriCpl::KeterampilanUmum->value,
    ])->assertRedirect(route('akademik.cpl.index'));

    expect($cplA->fresh()->deskripsi)->toBe('CPL prodi A diperbarui');
    expect($cplA->fresh()->kategori)->toBe(KategoriCpl::KeterampilanUmum);
    expect(AuditLog::where('aksi', 'cpl_diperbarui')->exists())->toBeTrue();

    $this->delete(route('akademik.cpl.destroy', $cplA))->assertRedirect(route('akademik.cpl.index'));
    expect(CplProdi::find($cplA->id_cpl))->toBeNull();
    expect(AuditLog::where('aksi', 'cpl_dihapus')->exists())->toBeTrue();
});

test('pengumuman difilter berdasarkan target role dan hanya dapat dikelola admin', function () {
    $admin = buatUserDenganRole('admin_akademik');
    $mahasiswa = buatMahasiswa();
    $dosen = buatDosen();

    $this->loginSebagai($admin);

    foreach ([
        ['judul' => 'Info Semua', 'target_role' => 'Semua'],
        ['judul' => 'Info Mahasiswa', 'target_role' => 'mahasiswa'],
        ['judul' => 'Info Dosen', 'target_role' => 'dosen'],
    ] as $item) {
        $this->post(route('pengumuman.store'), array_merge($item, [
            'isi' => 'Isi pengumuman '.$item['judul'],
        ]))->assertRedirect(route('pengumuman.index'));
    }

    $pengumumanSemua = Pengumuman::where('judul', 'Info Semua')->first();
    expect($pengumumanSemua)->not->toBeNull();
    expect($pengumumanSemua->id_user_pembuat)->toBe($admin->id_user);
    expect(AuditLog::where('aksi', 'pengumuman_dibuat')->exists())->toBeTrue();

    $this->from(route('pengumuman.create'))
        ->post(route('pengumuman.store'), [
            'judul' => 'Target tidak valid',
            'isi' => 'Isi',
            'target_role' => 'semua_orang',
        ])
        ->assertSessionHasErrors('target_role');

    $this->put(route('pengumuman.update', $pengumumanSemua), [
        'judul' => 'Info Semua (Revisi)',
        'isi' => 'Isi revisi',
        'target_role' => 'Semua',
    ])->assertRedirect(route('pengumuman.index'));
    expect($pengumumanSemua->fresh()->judul)->toBe('Info Semua (Revisi)');
    expect(AuditLog::where('aksi', 'pengumuman_diperbarui')->exists())->toBeTrue();

    $this->post(route('logout'));
    $this->loginSebagai($mahasiswa->user);

    $this->get(route('pengumuman.index'))
        ->assertOk()
        ->assertSee('Info Semua (Revisi)')
        ->assertSee('Info Mahasiswa')
        ->assertDontSee('Info Dosen');

    $this->get(route('pengumuman.create'))->assertForbidden();
    $this->post(route('pengumuman.store'), [
        'judul' => 'Tidak boleh',
        'isi' => 'Isi',
        'target_role' => 'Semua',
    ])->assertForbidden();

    $this->post(route('logout'));
    $this->loginSebagai($dosen->user);

    $this->get(route('pengumuman.index'))
        ->assertOk()
        ->assertSee('Info Semua (Revisi)')
        ->assertSee('Info Dosen')
        ->assertDontSee('Info Mahasiswa');

    $this->post(route('logout'));
    $this->loginSebagai($admin);

    $pengumumanDosen = Pengumuman::where('judul', 'Info Dosen')->firstOrFail();
    $this->delete(route('pengumuman.destroy', $pengumumanDosen))->assertRedirect(route('pengumuman.index'));
    expect(Pengumuman::find($pengumumanDosen->id_pengumuman))->toBeNull();
    expect(AuditLog::where('aksi', 'pengumuman_dihapus')->exists())->toBeTrue();
});

test('tagihan mahasiswa dapat dikelola dan mahasiswa melihat tagihannya sendiri', function () {
    $prodi = buatProdi();
    $prodiLain = buatProdi();
    $semester = buatSemester(true);
    $mahasiswa = buatMahasiswa($prodi);
    $mahasiswaLain = buatMahasiswa($prodiLain);
    $admin = buatUserDenganRole('admin_akademik');
    $adminProdi = buatUserDenganRole('admin_prodi', $prodi->id_prodi);

    $this->loginSebagai($admin);

    $this->post(route('akademik.tagihan.store'), [
        'nim' => $mahasiswa->nim,
        'id_semester' => $semester->id_semester,
        'jenis_tagihan' => 'UKT',
        'nominal' => 500000,
        'status_bayar' => StatusBayar::BelumBayar->value,
    ])->assertRedirect(route('akademik.tagihan.index'));

    $tagihanUkt = TagihanMahasiswa::where('nim', $mahasiswa->nim)->where('jenis_tagihan', 'UKT')->first();
    expect($tagihanUkt)->not->toBeNull();
    expect($tagihanUkt->status_bayar)->toBe(StatusBayar::BelumBayar);
    expect(AuditLog::where('aksi', 'tagihan_dibuat')->exists())->toBeTrue();

    // Update ke Lunas otomatis mengisi tanggal_bayar.
    $this->put(route('akademik.tagihan.update', $tagihanUkt), [
        'nim' => $mahasiswa->nim,
        'id_semester' => $semester->id_semester,
        'jenis_tagihan' => 'UKT',
        'nominal' => 500000,
        'status_bayar' => StatusBayar::Lunas->value,
        'tanggal_bayar' => null,
    ])->assertRedirect(route('akademik.tagihan.index'));

    $tagihanUkt->refresh();
    expect($tagihanUkt->status_bayar)->toBe(StatusBayar::Lunas);
    expect($tagihanUkt->tanggal_bayar)->not->toBeNull();
    expect(AuditLog::where('aksi', 'tagihan_diperbarui')->exists())->toBeTrue();

    // Tagihan belum bayar dapat ditandai lunas via tombol bayar.
    $this->post(route('akademik.tagihan.store'), [
        'nim' => $mahasiswa->nim,
        'id_semester' => $semester->id_semester,
        'jenis_tagihan' => 'Praktikum',
        'nominal' => 250000,
        'status_bayar' => StatusBayar::BelumBayar->value,
    ])->assertRedirect(route('akademik.tagihan.index'));

    $tagihanPraktikum = TagihanMahasiswa::where('jenis_tagihan', 'Praktikum')->firstOrFail();
    $this->from(route('akademik.tagihan.index'))
        ->post(route('akademik.tagihan.bayar', $tagihanPraktikum))
        ->assertRedirect(route('akademik.tagihan.index'));

    $tagihanPraktikum->refresh();
    expect($tagihanPraktikum->status_bayar)->toBe(StatusBayar::Lunas);
    expect($tagihanPraktikum->tanggal_bayar)->not->toBeNull();
    expect(AuditLog::where('aksi', 'tagihan_dibayar')->exists())->toBeTrue();

    // Tagihan belum bayar baru untuk tampilan mahasiswa.
    $this->post(route('akademik.tagihan.store'), [
        'nim' => $mahasiswa->nim,
        'id_semester' => $semester->id_semester,
        'jenis_tagihan' => 'Wisuda',
        'nominal' => 300000,
        'status_bayar' => StatusBayar::BelumBayar->value,
    ])->assertRedirect(route('akademik.tagihan.index'));

    // Admin prodi hanya boleh mengelola tagihan mahasiswa prodinya.
    $this->post(route('logout'));
    $this->loginSebagai($adminProdi);

    $this->post(route('akademik.tagihan.store'), [
        'nim' => $mahasiswaLain->nim,
        'id_semester' => $semester->id_semester,
        'jenis_tagihan' => 'UKT',
        'nominal' => 400000,
        'status_bayar' => StatusBayar::BelumBayar->value,
    ])->assertForbidden();

    $this->post(route('logout'));
    $this->loginSebagai($mahasiswa->user);

    $this->get(route('akademik.tagihan.index'))
        ->assertOk()
        ->assertSee('UKT')
        ->assertSee('Praktikum')
        ->assertSee('Wisuda')
        ->assertSee('Rp 300.000')
        ->assertDontSee($mahasiswaLain->nim);

    $this->get(route('akademik.tagihan.create'))->assertForbidden();
    $this->post(route('akademik.tagihan.store'), [
        'nim' => $mahasiswa->nim,
        'id_semester' => $semester->id_semester,
        'jenis_tagihan' => 'Tidak boleh',
        'nominal' => 10000,
        'status_bayar' => StatusBayar::BelumBayar->value,
    ])->assertForbidden();
});

test('portal orang tua hanya menampilkan data anak yang ditautkan', function () {
    $prodi = buatProdi();
    $semester = buatSemester(true);
    $anak = buatMahasiswa($prodi, override: ['nama' => 'Anak Tertaut']);
    $anakLain = buatMahasiswa($prodi, override: ['nama' => 'Anak Tidak Tertaut']);

    $orangTua = buatUserDenganRole('orang_tua');
    OrangTuaMahasiswa::create(['id_user' => $orangTua->id_user, 'nim' => $anak->nim]);

    $krs = buatKrs($anak, $semester, StatusAccKrs::Disetujui);
    Khs::create([
        'nim' => $anak->nim,
        'id_semester' => $semester->id_semester,
        'kode_krs' => $krs->kode_krs,
        'total_sks' => 3,
        'ips' => 3.5,
        'ipk' => 3.5,
    ]);

    TagihanMahasiswa::create([
        'nim' => $anak->nim,
        'id_semester' => $semester->id_semester,
        'jenis_tagihan' => 'UKT',
        'nominal' => 750000,
        'status_bayar' => StatusBayar::BelumBayar,
    ]);

    $dosen = buatDosen($prodi);
    $kelas = buatKelas($prodi);
    $ruang = buatRuangan();
    $mk = buatMataKuliah($prodi);
    $jadwal = buatJadwal($mk, $dosen, $kelas, $semester, $ruang);
    tambahDetailKrs($krs, $jadwal);

    Presensi::create([
        'id_jdwl' => $jadwal->id_jdwl,
        'nim' => $anak->nim,
        'pertemuan_ke' => 1,
        'tanggal' => now()->toDateString(),
        'status_kehadiran' => StatusKehadiran::Hadir,
    ]);

    $this->loginSebagai($orangTua);

    $this->get(route('portal.orang-tua'))
        ->assertOk()
        ->assertSee('Anak Tertaut')
        ->assertDontSee('Anak Tidak Tertaut')
        ->assertSee('3.50')
        ->assertSee('Rp 750.000')
        ->assertSee('Hadir: 1')
        ->assertSee($mk->nama_mk);

    // Orang tua tanpa anak tertaut melihat pesan kosong.
    $orangTuaKosong = buatUserDenganRole('orang_tua');
    $this->post(route('logout'));
    $this->loginSebagai($orangTuaKosong);

    $this->get(route('portal.orang-tua'))
        ->assertOk()
        ->assertSee('Belum ada mahasiswa yang ditautkan');

    // Mahasiswa tidak boleh mengakses portal orang tua.
    $this->post(route('logout'));
    $this->loginSebagai($anakLain->user);
    $this->get(route('portal.orang-tua'))->assertForbidden();
});

test('statistik pimpinan merangkum data kampus dan hanya untuk peran berwenang', function () {
    $prodi = buatProdi(['nama_prodi' => 'Teknik Informatika']);
    $semester = buatSemester(true, ['nama_semester' => 'Ganjil 2025']);
    $dosen = buatDosen($prodi);
    $kelas = buatKelas($prodi);
    $ruang = buatRuangan();
    $mk = buatMataKuliah($prodi);

    $mahasiswaAktif = buatMahasiswa($prodi, override: ['nama' => 'Mhs Aktif', 'status_mhs' => StatusMahasiswa::Aktif]);
    $mahasiswaLulus = buatMahasiswa($prodi, override: ['nama' => 'Mhs Lulus', 'status_mhs' => StatusMahasiswa::Lulus]);
    $mahasiswaLulus->user->update(['status_akun' => 'lulus']);

    buatJadwal($mk, $dosen, $kelas, $semester, $ruang);

    buatKrs($mahasiswaAktif, $semester, StatusAccKrs::Diajukan);
    $krsLulus = buatKrs($mahasiswaLulus, $semester, StatusAccKrs::Disetujui);

    Khs::create([
        'nim' => $mahasiswaLulus->nim,
        'id_semester' => $semester->id_semester,
        'kode_krs' => $krsLulus->kode_krs,
        'total_sks' => 4,
        'ips' => 3.75,
        'ipk' => 3.75,
    ]);

    TagihanMahasiswa::create([
        'nim' => $mahasiswaAktif->nim,
        'id_semester' => $semester->id_semester,
        'jenis_tagihan' => 'UKT',
        'nominal' => 1000000,
        'status_bayar' => StatusBayar::BelumBayar,
    ]);
    TagihanMahasiswa::create([
        'nim' => $mahasiswaAktif->nim,
        'id_semester' => $semester->id_semester,
        'jenis_tagihan' => 'Praktikum',
        'nominal' => 500000,
        'status_bayar' => StatusBayar::Lunas,
    ]);

    $pimpinan = buatUserDenganRole('pimpinan');

    $this->loginSebagai($pimpinan);

    $response = $this->get(route('pimpinan.statistik'));

    $response->assertOk()
        ->assertSee('Ringkasan Kampus')
        ->assertSee('Ganjil 2025')
        ->assertSee('Teknik Informatika');

    $response->assertViewHas('statistik', function (array $statistik): bool {
        return $statistik['total_mahasiswa'] === 2
            && $statistik['total_dosen'] === 1
            && $statistik['total_prodi'] === 1
            && $statistik['total_mata_kuliah'] === 1
            && $statistik['total_jadwal_semester'] === 1
            && $statistik['mahasiswa_aktif'] === 1
            && $statistik['lulusan'] === 1
            && $statistik['akun_lulus'] === 1
            && $statistik['rata_ipk'] === 3.75
            && $statistik['ipk_tertinggi'] === 3.75
            && $statistik['krs_menunggu'] === 1
            && (float) $statistik['tagihan_belum_bayar'] === 1000000.0
            && (float) $statistik['total_tagihan'] === 1500000.0;
    });

    $adminAkademik = buatUserDenganRole('admin_akademik');
    $this->post(route('logout'));
    $this->loginSebagai($adminAkademik);
    $this->get(route('pimpinan.statistik'))->assertOk();

    $this->post(route('logout'));
    $this->loginSebagai($mahasiswaAktif->user);
    $this->get(route('pimpinan.statistik'))->assertForbidden();

    $this->post(route('logout'));
    $this->loginSebagai($dosen->user);
    $this->get(route('pimpinan.statistik'))->assertForbidden();
});
