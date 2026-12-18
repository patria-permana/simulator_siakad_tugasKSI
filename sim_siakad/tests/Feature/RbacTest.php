<?php

use App\Enums\KategoriCpl;
use App\Enums\StatusAccKrs;
use App\Models\CplProdi;
use App\Models\Kelas;

test('mahasiswa tidak dapat mengakses halaman administrasi dan master', function () {
    $mahasiswa = buatMahasiswa();

    $this->loginSebagai($mahasiswa->user);

    $this->get(route('admin.users.index'))->assertForbidden();
    $this->get(route('admin.audit-logs.index'))->assertForbidden();
    $this->get(route('master.prodi.create'))->assertForbidden();
    $this->get(route('master.mahasiswa.create'))->assertForbidden();
    $this->get(route('pimpinan.statistik'))->assertForbidden();
    $this->get(route('akademik.jadwal.create'))->assertForbidden();
});

test('dosen tidak dapat mengakses halaman administrasi pengguna dan statistik pimpinan', function () {
    $dosen = buatDosen();

    $this->loginSebagai($dosen->user);

    $this->get(route('admin.users.index'))->assertForbidden();
    $this->get(route('pimpinan.statistik'))->assertForbidden();
    $this->get(route('master.dosen.create'))->assertForbidden();
    $this->get(route('nilai.index'))->assertOk();
    $this->get(route('presensi.index'))->assertOk();
});

test('admin akademik tidak dapat mengakses manajemen pengguna khusus super admin', function () {
    $admin = buatUserDenganRole('admin_akademik');

    $this->loginSebagai($admin);

    $this->get(route('admin.users.index'))->assertForbidden();
    $this->get(route('admin.audit-logs.index'))->assertForbidden();
    $this->get(route('pimpinan.statistik'))->assertOk();
    $this->get(route('master.prodi.create'))->assertOk();
});

test('super admin dapat mengakses seluruh halaman', function () {
    $superAdmin = buatUserDenganRole('super_admin');
    $prodi = buatProdi();

    $this->loginSebagai($superAdmin);

    $this->get(route('admin.users.index'))->assertOk();
    $this->get(route('admin.audit-logs.index'))->assertOk();
    $this->get(route('admin.users.create'))->assertOk();
    $this->get(route('master.prodi.create'))->assertOk();
    $this->get(route('pimpinan.statistik'))->assertOk();
    $this->get(route('portal.orang-tua'))->assertOk();

    // Gate::before memberikan akses penuh pada policy.
    expect($superAdmin->can('update', $prodi))->toBeTrue();
});

test('orang tua hanya dapat mengakses portal orang tua', function () {
    $orangTua = buatUserDenganRole('orang_tua');

    $this->loginSebagai($orangTua);

    $this->get(route('portal.orang-tua'))->assertOk();
    $this->get(route('akademik.krs.index'))->assertForbidden();
    $this->get(route('edlink.materi.index'))->assertForbidden();
});

test('admin prodi hanya melihat dan mengelola data program studinya', function () {
    $prodiA = buatProdi(['kode_prodi' => 'PA', 'nama_prodi' => 'Prodi A']);
    $prodiB = buatProdi(['kode_prodi' => 'PB', 'nama_prodi' => 'Prodi B']);
    $adminA = buatUserDenganRole('admin_prodi', $prodiA->id_prodi);

    $cplA = CplProdi::create([
        'id_prodi' => $prodiA->id_prodi,
        'kode_cpl' => 'CPL-A1',
        'deskripsi' => 'CPL Prodi A',
        'kategori' => KategoriCpl::Pengetahuan,
    ]);
    $cplB = CplProdi::create([
        'id_prodi' => $prodiB->id_prodi,
        'kode_cpl' => 'CPL-B1',
        'deskripsi' => 'CPL Prodi B',
        'kategori' => KategoriCpl::Pengetahuan,
    ]);

    $kelasA = buatKelas($prodiA);
    buatKelas($prodiB);
    $mhsA = buatMahasiswa($prodiA);
    $mhsB = buatMahasiswa($prodiB);

    $this->loginSebagai($adminA);

    $this->get(route('akademik.cpl.index'))
        ->assertOk()
        ->assertSee('CPL-A1')
        ->assertDontSee('CPL-B1');

    $this->post(route('akademik.cpl.store'), [
        'id_prodi' => $prodiB->id_prodi,
        'kode_cpl' => 'CPL-B2',
        'deskripsi' => 'Tidak boleh',
        'kategori' => KategoriCpl::Pengetahuan->value,
    ])->assertForbidden();

    $this->put(route('akademik.cpl.update', $cplB), [
        'id_prodi' => $prodiB->id_prodi,
        'kode_cpl' => 'CPL-B1',
        'deskripsi' => 'Diubah',
        'kategori' => KategoriCpl::Pengetahuan->value,
    ])->assertForbidden();

    $this->put(route('akademik.cpl.update', $cplA), [
        'id_prodi' => $prodiA->id_prodi,
        'kode_cpl' => 'CPL-A1',
        'deskripsi' => 'Diperbarui',
        'kategori' => KategoriCpl::Pengetahuan->value,
    ])->assertRedirect(route('akademik.cpl.index'));

    expect($cplA->fresh()->deskripsi)->toBe('Diperbarui');

    $this->post(route('master.kelas.store'), [
        'kode_kls' => 'KLS-BARU',
        'id_prodi' => $prodiB->id_prodi,
        'nama_kelas' => 'Kelas B',
        'angkatan' => 2024,
    ])->assertForbidden();

    $this->post(route('master.kelas.store'), [
        'kode_kls' => 'KLS-A-BARU',
        'id_prodi' => $prodiA->id_prodi,
        'nama_kelas' => 'Kelas A Baru',
        'angkatan' => 2024,
    ])->assertRedirect(route('master.kelas.index'));

    expect(Kelas::where('kode_kls', 'KLS-A-BARU')->exists())->toBeTrue();

    $this->get(route('master.mahasiswa.edit', $mhsB))->assertForbidden();
    $this->get(route('master.mahasiswa.edit', $mhsA))->assertOk();

    $this->get(route('master.mahasiswa.index'))
        ->assertOk()
        ->assertSee($mhsA->nama)
        ->assertDontSee($mhsB->nama);
});

test('kaprodi hanya dapat menyetujui KRS mahasiswa dalam cakupan prodinya', function () {
    $prodiA = buatProdi(['kode_prodi' => 'KA']);
    $prodiB = buatProdi(['kode_prodi' => 'KB']);
    $kaprodiA = buatUserDenganRole('kaprodi', $prodiA->id_prodi);
    $semester = buatSemester();

    $mhsA = buatMahasiswa($prodiA);
    $mhsB = buatMahasiswa($prodiB);

    $krsA = buatKrs($mhsA, $semester, StatusAccKrs::Diajukan);
    $krsB = buatKrs($mhsB, $semester, StatusAccKrs::Diajukan);

    $this->loginSebagai($kaprodiA);

    $this->post(route('akademik.krs.approve', $krsA))->assertRedirect();
    expect($krsA->fresh()->status_acc)->toBe(StatusAccKrs::Disetujui);

    $this->post(route('akademik.krs.approve', $krsB))->assertForbidden();
    expect($krsB->fresh()->status_acc)->toBe(StatusAccKrs::Diajukan);
});

test('tamu tidak dapat mengakses route terproteksi', function () {
    $semester = buatSemester();
    $mahasiswa = buatMahasiswa();

    $this->get(route('akademik.krs.index'))->assertRedirect(route('login'));
    $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    $this->get(route('portal.orang-tua'))->assertRedirect(route('login'));
});
