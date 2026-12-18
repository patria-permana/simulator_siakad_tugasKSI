<?php

use App\Enums\JenisKegiatanKalender;
use App\Enums\StatusAccKrs;
use App\Enums\StatusAmbil;
use App\Enums\StatusMahasiswa;
use App\Models\AuditLog;
use App\Models\Krs;
use App\Models\KrsDetail;

function siapkanPengisianKrs(): array
{
    $prodi = buatProdi();
    $kaprodi = buatDosen($prodi);
    beriRole($kaprodi->user, 'kaprodi', $prodi->id_prodi);
    $prodi->update(['nidn_kaprodi' => $kaprodi->nidn]);
    $semester = buatSemester(true);
    buatKalender($semester, JenisKegiatanKalender::Krs);

    return [$prodi, $kaprodi, $semester];
}

test('mahasiswa dapat membuat KRS pada masa pengisian dengan kode dan PA yang benar', function () {
    [$prodi, $kaprodi, $semester] = siapkanPengisianKrs();
    $mahasiswa = buatMahasiswa($prodi);

    $this->loginSebagai($mahasiswa->user);

    $this->post(route('akademik.krs.store'))->assertRedirect();

    $krs = Krs::where('nim', $mahasiswa->nim)->first();
    expect($krs)->not->toBeNull();
    expect($krs->kode_krs)->toBe('KRS-'.$semester->id_semester.'-'.$mahasiswa->nim);
    expect($krs->status_acc)->toBe(StatusAccKrs::Draft);
    expect($krs->nidn_pa)->toBe($kaprodi->nidn);
    expect(AuditLog::where('aksi', 'krs_dibuat')->where('id_user', $mahasiswa->user->id_user)->exists())->toBeTrue();
});

test('pembuatan KRS di luar masa pengisian ditolak', function () {
    $prodi = buatProdi();
    $semester = buatSemester(true);
    $mahasiswa = buatMahasiswa($prodi);

    $this->loginSebagai($mahasiswa->user);

    $this->from(route('akademik.krs.index'))
        ->post(route('akademik.krs.store'))
        ->assertRedirect(route('akademik.krs.index'))
        ->assertSessionHasErrors('krs');

    expect(Krs::where('nim', $mahasiswa->nim)->exists())->toBeFalse();
});

test('mahasiswa non-aktif tidak dapat membuat KRS', function () {
    [$prodi, , $semester] = siapkanPengisianKrs();
    $mahasiswa = buatMahasiswa($prodi, override: ['status_mhs' => StatusMahasiswa::Cuti]);

    $this->loginSebagai($mahasiswa->user);

    $this->from(route('akademik.krs.index'))
        ->post(route('akademik.krs.store'))
        ->assertSessionHasErrors('krs');

    expect(Krs::where('nim', $mahasiswa->nim)->exists())->toBeFalse();
});

test('detail KRS memvalidasi semester, prodi, dan duplikasi mata kuliah', function () {
    [$prodi, , $semester] = siapkanPengisianKrs();
    $prodiLain = buatProdi();
    $semesterLain = buatSemester(false);

    $mahasiswa = buatMahasiswa($prodi);
    $kelas = buatKelas($prodi);
    $dosen = buatDosen($prodi);
    $ruang = buatRuangan();
    $ruangLain = buatRuangan();

    $mk = buatMataKuliah($prodi);
    $mkLain = buatMataKuliah($prodi);
    $mkProdiLain = buatMataKuliah($prodiLain);

    $jadwal = buatJadwal($mk, $dosen, $kelas, $semester, $ruang);
    $jadwalMkSama = buatJadwal($mk, $dosen, $kelas, $semester, $ruangLain, ['hari' => 'Selasa']);
    $jadwalMkLain = buatJadwal($mkLain, $dosen, $kelas, $semester, $ruangLain, ['hari' => 'Rabu']);
    $jadwalProdiLain = buatJadwal($mkProdiLain, $dosen, $kelas, $semester, $ruangLain, ['hari' => 'Kamis']);
    $jadwalSemesterLain = buatJadwal($mk, $dosen, $kelas, $semesterLain, $ruangLain, ['hari' => 'Jumat']);

    $krs = buatKrs($mahasiswa, $semester);
    $this->loginSebagai($mahasiswa->user);

    $this->post(route('akademik.krs.detail.store', $krs), ['id_jdwl' => $jadwal->id_jdwl])
        ->assertRedirect();
    $detail = KrsDetail::where('kode_krs', $krs->kode_krs)->first();
    expect($detail)->not->toBeNull();
    expect($detail->status_ambil)->toBe(StatusAmbil::Baru);

    $this->from(route('akademik.krs.show', $krs))
        ->post(route('akademik.krs.detail.store', $krs), ['id_jdwl' => $jadwalMkSama->id_jdwl])
        ->assertSessionHasErrors('jadwal');

    $this->from(route('akademik.krs.show', $krs))
        ->post(route('akademik.krs.detail.store', $krs), ['id_jdwl' => $jadwalProdiLain->id_jdwl])
        ->assertSessionHasErrors('jadwal');

    $this->from(route('akademik.krs.show', $krs))
        ->post(route('akademik.krs.detail.store', $krs), ['id_jdwl' => $jadwalSemesterLain->id_jdwl])
        ->assertSessionHasErrors('jadwal');

    $this->post(route('akademik.krs.detail.store', $krs), ['id_jdwl' => $jadwalMkLain->id_jdwl])
        ->assertRedirect();
    expect(KrsDetail::where('kode_krs', $krs->kode_krs)->count())->toBe(2);

    $this->delete(route('akademik.krs.detail.destroy', [$krs, $detail]))->assertRedirect();
    expect(KrsDetail::find($detail->id_krs_detail))->toBeNull();
    expect(AuditLog::where('aksi', 'krs_detail_dihapus')->exists())->toBeTrue();

    // Jadwal semester lain tidak boleh dipakai meskipun mata kuliahnya sama.
    $this->from(route('akademik.krs.show', $krs))
        ->post(route('akademik.krs.detail.store', $krs), ['id_jdwl' => $jadwalSemesterLain->id_jdwl])
        ->assertSessionHasErrors('jadwal');
});

test('mata kuliah yang pernah diambil ditandai Mengulang', function () {
    [$prodi, , $semester] = siapkanPengisianKrs();
    $semesterLama = buatSemester(false);
    $mahasiswa = buatMahasiswa($prodi);
    $kelas = buatKelas($prodi);
    $dosen = buatDosen($prodi);
    $ruang = buatRuangan();
    $mk = buatMataKuliah($prodi);

    $jadwalLama = buatJadwal($mk, $dosen, $kelas, $semesterLama, $ruang);
    $krsLama = buatKrs($mahasiswa, $semesterLama, StatusAccKrs::Disetujui);
    tambahDetailKrs($krsLama, $jadwalLama);

    $jadwalBaru = buatJadwal($mk, $dosen, $kelas, $semester, $ruang);
    $krsBaru = buatKrs($mahasiswa, $semester);

    $this->loginSebagai($mahasiswa->user);

    $this->post(route('akademik.krs.detail.store', $krsBaru), ['id_jdwl' => $jadwalBaru->id_jdwl])
        ->assertRedirect();

    $detail = KrsDetail::where('kode_krs', $krsBaru->kode_krs)->first();
    expect($detail->status_ambil)->toBe(StatusAmbil::Mengulang);
});

test('alur pengajuan, persetujuan, penolakan, dan revisi KRS berjalan sesuai status', function () {
    [$prodi, $kaprodi, $semester] = siapkanPengisianKrs();
    $mahasiswa = buatMahasiswa($prodi);
    $mahasiswaLain = buatMahasiswa($prodi);
    $kelas = buatKelas($prodi);
    $dosen = buatDosen($prodi);
    $ruang = buatRuangan();
    $mk = buatMataKuliah($prodi);
    $jadwal = buatJadwal($mk, $dosen, $kelas, $semester, $ruang);

    $krs = buatKrs($mahasiswa, $semester);
    $this->loginSebagai($mahasiswa->user);

    $this->from(route('akademik.krs.show', $krs))
        ->post(route('akademik.krs.submit', $krs))
        ->assertSessionHasErrors('krs');

    $this->post(route('akademik.krs.detail.store', $krs), ['id_jdwl' => $jadwal->id_jdwl])->assertRedirect();
    $this->post(route('akademik.krs.submit', $krs))->assertRedirect();
    expect($krs->fresh()->status_acc)->toBe(StatusAccKrs::Diajukan);

    $detail = KrsDetail::where('kode_krs', $krs->kode_krs)->first();
    $this->post(route('akademik.krs.detail.store', $krs), ['id_jdwl' => $jadwal->id_jdwl])->assertForbidden();
    $this->delete(route('akademik.krs.detail.destroy', [$krs, $detail]))->assertForbidden();

    // Mahasiswa lain tidak boleh melihat KRS ini.
    $this->post(route('logout'));
    $this->loginSebagai($mahasiswaLain->user);
    $this->get(route('akademik.krs.show', $krs))->assertForbidden();

    $this->post(route('logout'));
    $this->loginSebagai($kaprodi->user);
    $this->post(route('akademik.krs.approve', $krs))->assertRedirect();
    expect($krs->fresh()->status_acc)->toBe(StatusAccKrs::Disetujui);
    expect(AuditLog::where('aksi', 'krs_disetujui')->where('id_user', $kaprodi->user->id_user)->exists())->toBeTrue();

    // KRS yang sudah disetujui tidak dapat disetujui ulang.
    $this->from(route('akademik.krs.show', $krs))
        ->post(route('akademik.krs.approve', $krs))
        ->assertSessionHasErrors('krs');

    // Alur penolakan dan revisi.
    $krsDua = buatKrs($mahasiswaLain, $semester, StatusAccKrs::Diajukan);
    $this->post(route('akademik.krs.reject', $krsDua))->assertRedirect();
    expect($krsDua->fresh()->status_acc)->toBe(StatusAccKrs::Ditolak);

    $this->post(route('logout'));
    $this->loginSebagai($mahasiswaLain->user);
    $this->post(route('akademik.krs.revise', $krsDua))->assertRedirect();
    expect($krsDua->fresh()->status_acc)->toBe(StatusAccKrs::Draft);
});
