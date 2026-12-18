<?php

use App\Enums\Hari;
use App\Enums\JenisJadwal;
use App\Enums\StatusAccKrs;
use App\Enums\StatusKehadiran;
use App\Models\AuditLog;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Presensi;
use App\Models\ProgramStudi;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\User;

/**
 * @return array{prodi: ProgramStudi, semester: Semester, dosen: Dosen, kelas: Kelas, ruang: Ruangan, mk: MataKuliah, admin: User}
 */
function siapkanJadwal(): array
{
    $prodi = buatProdi();
    $semester = buatSemester(true);
    $dosen = buatDosen($prodi);
    $kelas = buatKelas($prodi);
    $ruang = buatRuangan();
    $mk = buatMataKuliah($prodi);
    $admin = buatUserDenganRole('admin_akademik');

    return compact('prodi', 'semester', 'dosen', 'kelas', 'ruang', 'mk', 'admin');
}

/**
 * @param  array<string, mixed>  $override
 * @return array<string, mixed>
 */
function payloadJadwal(array $data, array $override = []): array
{
    return array_merge([
        'kode_mk' => $data['mk']->kode_mk,
        'nidn' => $data['dosen']->nidn,
        'kode_kls' => $data['kelas']->kode_kls,
        'id_semester' => $data['semester']->id_semester,
        'id_ruang' => $data['ruang']->id_ruang,
        'hari' => Hari::Senin->value,
        'jam_mulai' => '08:00',
        'jam_selesai' => '10:00',
        'jenis' => JenisJadwal::Teori->value,
    ], $override);
}

test('admin akademik dapat membuat jadwal dan validasi jam ditolak bila selesai tidak setelah mulai', function () {
    $data = siapkanJadwal();

    $this->loginSebagai($data['admin']);

    $this->post(route('akademik.jadwal.store'), payloadJadwal($data))->assertRedirect();

    $jadwal = Jadwal::where('kode_mk', $data['mk']->kode_mk)->first();
    expect($jadwal)->not->toBeNull();
    expect($jadwal->hari)->toBe(Hari::Senin);
    expect($jadwal->jenis)->toBe(JenisJadwal::Teori);
    expect(AuditLog::where('aksi', 'jadwal_dibuat')->where('id_user', $data['admin']->id_user)->exists())->toBeTrue();

    $this->from(route('akademik.jadwal.create'))
        ->post(route('akademik.jadwal.store'), payloadJadwal($data, [
            'hari' => Hari::Selasa->value,
            'jam_mulai' => '10:00',
            'jam_selesai' => '09:00',
        ]))
        ->assertSessionHasErrors('jam_selesai');

    $this->from(route('akademik.jadwal.create'))
        ->post(route('akademik.jadwal.store'), payloadJadwal($data, [
            'hari' => 'Minggu',
        ]))
        ->assertSessionHasErrors('hari');

    expect(Jadwal::count())->toBe(1);
});

test('jadwal menolak bentrok ruangan, dosen, dan kelas serta mengizinkan jadwal berurutan atau semester lain', function () {
    $data = siapkanJadwal();
    $dosenLain = buatDosen($data['prodi']);
    $kelasLain = buatKelas($data['prodi']);
    $ruangLain = buatRuangan();
    $mkLain = buatMataKuliah($data['prodi']);
    $semesterLain = buatSemester(false);

    $this->loginSebagai($data['admin']);

    $this->post(route('akademik.jadwal.store'), payloadJadwal($data))->assertRedirect();
    expect(Jadwal::count())->toBe(1);

    // Bentrok ruangan: dosen dan kelas berbeda, ruangan sama, jam beririsan.
    $this->from(route('akademik.jadwal.create'))
        ->post(route('akademik.jadwal.store'), [
            'kode_mk' => $mkLain->kode_mk,
            'nidn' => $dosenLain->nidn,
            'kode_kls' => $kelasLain->kode_kls,
            'id_semester' => $data['semester']->id_semester,
            'id_ruang' => $data['ruang']->id_ruang,
            'hari' => Hari::Senin->value,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'jenis' => JenisJadwal::Teori->value,
        ])
        ->assertSessionHasErrors('id_ruang');

    // Bentrok dosen: ruangan dan kelas berbeda, dosen sama.
    $this->from(route('akademik.jadwal.create'))
        ->post(route('akademik.jadwal.store'), [
            'kode_mk' => $mkLain->kode_mk,
            'nidn' => $data['dosen']->nidn,
            'kode_kls' => $kelasLain->kode_kls,
            'id_semester' => $data['semester']->id_semester,
            'id_ruang' => $ruangLain->id_ruang,
            'hari' => Hari::Senin->value,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'jenis' => JenisJadwal::Teori->value,
        ])
        ->assertSessionHasErrors('nidn');

    // Bentrok kelas: ruangan dan dosen berbeda, kelas sama.
    $this->from(route('akademik.jadwal.create'))
        ->post(route('akademik.jadwal.store'), [
            'kode_mk' => $mkLain->kode_mk,
            'nidn' => $dosenLain->nidn,
            'kode_kls' => $data['kelas']->kode_kls,
            'id_semester' => $data['semester']->id_semester,
            'id_ruang' => $ruangLain->id_ruang,
            'hari' => Hari::Senin->value,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'jenis' => JenisJadwal::Teori->value,
        ])
        ->assertSessionHasErrors('kode_kls');

    expect(Jadwal::count())->toBe(1);

    // Berurutan tepat setelah jadwal pertama (10:00-12:00) tidak bentrok.
    $this->post(route('akademik.jadwal.store'), [
        'kode_mk' => $mkLain->kode_mk,
        'nidn' => $data['dosen']->nidn,
        'kode_kls' => $data['kelas']->kode_kls,
        'id_semester' => $data['semester']->id_semester,
        'id_ruang' => $data['ruang']->id_ruang,
        'hari' => Hari::Senin->value,
        'jam_mulai' => '10:00',
        'jam_selesai' => '12:00',
        'jenis' => JenisJadwal::Teori->value,
    ])->assertRedirect();

    // Semester lain, hari dan jam sama, tetap boleh.
    $this->post(route('akademik.jadwal.store'), payloadJadwal($data, [
        'id_semester' => $semesterLain->id_semester,
    ]))->assertRedirect();

    // Hari berbeda boleh.
    $this->post(route('akademik.jadwal.store'), payloadJadwal($data, [
        'hari' => Hari::Selasa->value,
    ]))->assertRedirect();

    expect(Jadwal::count())->toBe(4);
});

test('update jadwal mengabaikan bentrok dengan dirinya sendiri, menghapus jadwal terblokir jika sudah diambil di KRS', function () {
    $data = siapkanJadwal();
    $jadwal = buatJadwal($data['mk'], $data['dosen'], $data['kelas'], $data['semester'], $data['ruang']);

    $this->loginSebagai($data['admin']);

    // Update tanpa mengubah slot tidak dianggap bentrok dengan diri sendiri.
    $this->put(route('akademik.jadwal.update', $jadwal), payloadJadwal($data, [
        'jam_mulai' => '08:00',
        'jam_selesai' => '10:00',
        'materi_ringkas' => 'Materi ringkas baru',
    ]))->assertRedirect();

    expect($jadwal->fresh()->materi_ringkas)->toBe('Materi ringkas baru');
    expect(AuditLog::where('aksi', 'jadwal_diperbarui')->exists())->toBeTrue();

    // Update ke slot yang bentrok dengan jadwal lain ditolak.
    $jadwalLain = buatJadwal($data['mk'], $data['dosen'], $data['kelas'], $data['semester'], $data['ruang'], [
        'hari' => Hari::Selasa,
        'jam_mulai' => '08:00:00',
        'jam_selesai' => '10:00:00',
    ]);

    $this->from(route('akademik.jadwal.edit', $jadwalLain))
        ->put(route('akademik.jadwal.update', $jadwalLain), payloadJadwal($data, [
            'hari' => Hari::Senin->value,
        ]))
        ->assertSessionHasErrors('id_ruang');

    // Hapus jadwal yang belum diambil mahasiswa berhasil.
    $this->delete(route('akademik.jadwal.destroy', $jadwalLain))->assertRedirect();
    expect(Jadwal::find($jadwalLain->id_jdwl))->toBeNull();
    expect(AuditLog::where('aksi', 'jadwal_dihapus')->exists())->toBeTrue();

    // Jadwal yang sudah diambil mahasiswa tidak dapat dihapus.
    $mahasiswa = buatMahasiswa($data['prodi']);
    $krs = buatKrs($mahasiswa, $data['semester'], StatusAccKrs::Disetujui);
    tambahDetailKrs($krs, $jadwal);

    $this->from(route('akademik.jadwal.index'))
        ->delete(route('akademik.jadwal.destroy', $jadwal))
        ->assertSessionHasErrors('jadwal');

    expect(Jadwal::find($jadwal->id_jdwl))->not->toBeNull();
});

test('admin prodi hanya dapat mengelola jadwal mata kuliah prodi yang dapat diakses', function () {
    $prodi = buatProdi();
    $prodiLain = buatProdi();
    $semester = buatSemester(true);
    $dosen = buatDosen($prodi);
    $kelas = buatKelas($prodi);
    $kelasLain = buatKelas($prodiLain);
    $ruang = buatRuangan();
    $mk = buatMataKuliah($prodi);
    $mkLain = buatMataKuliah($prodiLain);

    $adminProdi = buatUserDenganRole('admin_prodi', $prodi->id_prodi);

    $jadwalProdiLain = buatJadwal($mkLain, $dosen, $kelasLain, $semester, $ruang);

    $this->loginSebagai($adminProdi);

    $this->post(route('akademik.jadwal.store'), [
        'kode_mk' => $mk->kode_mk,
        'nidn' => $dosen->nidn,
        'kode_kls' => $kelas->kode_kls,
        'id_semester' => $semester->id_semester,
        'id_ruang' => $ruang->id_ruang,
        'hari' => Hari::Rabu->value,
        'jam_mulai' => '08:00',
        'jam_selesai' => '10:00',
        'jenis' => JenisJadwal::Teori->value,
    ])->assertRedirect();

    $this->post(route('akademik.jadwal.store'), [
        'kode_mk' => $mkLain->kode_mk,
        'nidn' => $dosen->nidn,
        'kode_kls' => $kelasLain->kode_kls,
        'id_semester' => $semester->id_semester,
        'id_ruang' => $ruang->id_ruang,
        'hari' => Hari::Kamis->value,
        'jam_mulai' => '08:00',
        'jam_selesai' => '10:00',
        'jenis' => JenisJadwal::Teori->value,
    ])->assertForbidden();

    $this->get(route('akademik.jadwal.edit', $jadwalProdiLain))->assertForbidden();
    $this->put(route('akademik.jadwal.update', $jadwalProdiLain), payloadJadwal([
        'mk' => $mkLain,
        'dosen' => $dosen,
        'kelas' => $kelasLain,
        'semester' => $semester,
        'ruang' => $ruang,
    ]))->assertForbidden();
    $this->delete(route('akademik.jadwal.destroy', $jadwalProdiLain))->assertForbidden();
});

test('dosen pengampu dapat menyimpan presensi batch mahasiswa terdaftar dan mahasiswa melihat presensi sendiri', function () {
    $prodi = buatProdi();
    $semester = buatSemester(true);
    $dosen = buatDosen($prodi);
    $kelas = buatKelas($prodi);
    $ruang = buatRuangan();
    $mk = buatMataKuliah($prodi);
    $jadwal = buatJadwal($mk, $dosen, $kelas, $semester, $ruang);

    $mahasiswaSatu = buatMahasiswa($prodi);
    $mahasiswaDua = buatMahasiswa($prodi);
    $mahasiswaTidakTerdaftar = buatMahasiswa($prodi);

    $krsSatu = buatKrs($mahasiswaSatu, $semester, StatusAccKrs::Disetujui);
    tambahDetailKrs($krsSatu, $jadwal);
    $krsDua = buatKrs($mahasiswaDua, $semester, StatusAccKrs::Disetujui);
    tambahDetailKrs($krsDua, $jadwal);

    $this->loginSebagai($dosen->user);

    $this->get(route('presensi.kelola', $jadwal))
        ->assertOk()
        ->assertSee($mahasiswaSatu->nama)
        ->assertSee($mahasiswaDua->nama)
        ->assertDontSee($mahasiswaTidakTerdaftar->nama);

    $this->post(route('presensi.store', $jadwal), [
        'pertemuan_ke' => 1,
        'tanggal' => now()->toDateString(),
        'statuses' => [
            $mahasiswaSatu->nim => StatusKehadiran::Hadir->value,
            $mahasiswaDua->nim => StatusKehadiran::Izin->value,
            $mahasiswaTidakTerdaftar->nim => StatusKehadiran::Alfa->value,
        ],
    ])->assertRedirect(route('presensi.kelola', ['jadwal' => $jadwal, 'pertemuan' => 1]));

    expect(Presensi::where('id_jdwl', $jadwal->id_jdwl)->count())->toBe(2);
    expect(Presensi::where('nim', $mahasiswaSatu->nim)->first()->status_kehadiran)->toBe(StatusKehadiran::Hadir);
    expect(Presensi::where('nim', $mahasiswaDua->nim)->first()->status_kehadiran)->toBe(StatusKehadiran::Izin);
    expect(Presensi::where('nim', $mahasiswaTidakTerdaftar->nim)->exists())->toBeFalse();
    expect(AuditLog::where('aksi', 'presensi_disimpan')->exists())->toBeTrue();

    // Simpan ulang pertemuan yang sama bersifat updateOrCreate, bukan duplikasi.
    $this->post(route('presensi.store', $jadwal), [
        'pertemuan_ke' => 1,
        'tanggal' => now()->toDateString(),
        'statuses' => [
            $mahasiswaSatu->nim => StatusKehadiran::Sakit->value,
            $mahasiswaDua->nim => StatusKehadiran::Alfa->value,
        ],
    ])->assertRedirect();

    expect(Presensi::where('id_jdwl', $jadwal->id_jdwl)->count())->toBe(2);
    expect(Presensi::where('nim', $mahasiswaSatu->nim)->first()->status_kehadiran)->toBe(StatusKehadiran::Sakit);

    // Pertemuan berikutnya menambah baris baru.
    $this->post(route('presensi.store', $jadwal), [
        'pertemuan_ke' => 16,
        'tanggal' => now()->toDateString(),
        'statuses' => [
            $mahasiswaSatu->nim => StatusKehadiran::Hadir->value,
            $mahasiswaDua->nim => StatusKehadiran::Hadir->value,
        ],
    ])->assertRedirect();

    expect(Presensi::where('id_jdwl', $jadwal->id_jdwl)->count())->toBe(4);

    // Validasi pertemuan dan status.
    $this->from(route('presensi.kelola', $jadwal))
        ->post(route('presensi.store', $jadwal), [
            'pertemuan_ke' => 17,
            'tanggal' => now()->toDateString(),
            'statuses' => [$mahasiswaSatu->nim => StatusKehadiran::Hadir->value],
        ])
        ->assertSessionHasErrors('pertemuan_ke');

    $this->from(route('presensi.kelola', $jadwal))
        ->post(route('presensi.store', $jadwal), [
            'pertemuan_ke' => 0,
            'tanggal' => now()->toDateString(),
            'statuses' => [$mahasiswaSatu->nim => StatusKehadiran::Hadir->value],
        ])
        ->assertSessionHasErrors('pertemuan_ke');

    $this->from(route('presensi.kelola', $jadwal))
        ->post(route('presensi.store', $jadwal), [
            'pertemuan_ke' => 2,
            'tanggal' => now()->toDateString(),
            'statuses' => [$mahasiswaSatu->nim => 'Bolos'],
        ])
        ->assertSessionHasErrors('statuses.'.$mahasiswaSatu->nim);

    // Mahasiswa melihat presensinya sendiri.
    $this->post(route('logout'));
    $this->loginSebagai($mahasiswaSatu->user);

    $this->get(route('presensi.index'))
        ->assertOk()
        ->assertSee($mk->nama_mk)
        ->assertSee('Sakit')
        ->assertSee('Hadir');

    // Mahasiswa tidak boleh mengakses halaman kelola presensi.
    $this->get(route('presensi.kelola', $jadwal))->assertForbidden();
    $this->post(route('presensi.store', $jadwal), [
        'pertemuan_ke' => 3,
        'tanggal' => now()->toDateString(),
        'statuses' => [$mahasiswaSatu->nim => StatusKehadiran::Hadir->value],
    ])->assertForbidden();
});

test('dosen yang bukan pengampu tidak dapat mengelola presensi jadwal tersebut', function () {
    $prodi = buatProdi();
    $semester = buatSemester(true);
    $dosen = buatDosen($prodi);
    $dosenLain = buatDosen($prodi);
    $kelas = buatKelas($prodi);
    $ruang = buatRuangan();
    $mk = buatMataKuliah($prodi);
    $jadwal = buatJadwal($mk, $dosen, $kelas, $semester, $ruang);
    $mahasiswa = buatMahasiswa($prodi);
    $krs = buatKrs($mahasiswa, $semester, StatusAccKrs::Disetujui);
    tambahDetailKrs($krs, $jadwal);

    $this->loginSebagai($dosenLain->user);

    $this->get(route('presensi.kelola', $jadwal))->assertForbidden();
    $this->post(route('presensi.store', $jadwal), [
        'pertemuan_ke' => 1,
        'tanggal' => now()->toDateString(),
        'statuses' => [$mahasiswa->nim => StatusKehadiran::Hadir->value],
    ])->assertForbidden();

    expect(Presensi::count())->toBe(0);
});
