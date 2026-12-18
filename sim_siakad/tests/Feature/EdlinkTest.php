<?php

use App\Enums\StatusAccKrs;
use App\Models\AuditLog;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MateriSesi;
use App\Models\PengumpulanTugas;
use App\Models\ProgramStudi;
use App\Models\Semester;
use App\Models\Tugas;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * @return array{prodi: ProgramStudi, mahasiswa: Mahasiswa, dosen: Dosen, jadwal: Jadwal, semester: Semester, krs: Krs}
 */
function siapkanEdlink(): array
{
    $prodi = buatProdi();
    $mahasiswa = buatMahasiswa($prodi);
    $dosen = buatDosen($prodi);
    $kelas = buatKelas($prodi);
    $ruang = buatRuangan();
    $mk = buatMataKuliah($prodi);
    $semester = buatSemester(true);
    $jadwal = buatJadwal($mk, $dosen, $kelas, $semester, $ruang);
    $krs = buatKrs($mahasiswa, $semester, StatusAccKrs::Disetujui);
    tambahDetailKrs($krs, $jadwal);

    return compact('prodi', 'mahasiswa', 'dosen', 'jadwal', 'semester', 'krs');
}

test('dosen dapat mengelola materi sesi beserta unggahan berkas', function () {
    Storage::fake('public');
    ['dosen' => $dosen, 'jadwal' => $jadwal, 'mahasiswa' => $mahasiswa] = siapkanEdlink();
    $dosenLain = buatDosen();

    $this->loginSebagai($dosen->user);

    $this->get(route('edlink.materi.kelola', $jadwal))->assertOk();

    $this->post(route('edlink.materi.store', $jadwal), [
        'pertemuan_ke' => 1,
        'judul' => 'Pengantar Basis Data',
        'deskripsi' => 'Materi pertemuan pertama',
        'file' => UploadedFile::fake()->create('materi.pdf', 200, 'application/pdf'),
    ])->assertRedirect();

    $materi = MateriSesi::where('id_jdwl', $jadwal->id_jdwl)->first();
    expect($materi)->not->toBeNull();
    expect($materi->pertemuan_ke)->toBe(1);
    expect($materi->judul)->toBe('Pengantar Basis Data');
    expect($materi->file_url)->not->toBeNull();
    expect(count(Storage::disk('public')->allFiles('materi')))->toBe(1);
    expect(AuditLog::where('aksi', 'materi_dibuat')->exists())->toBeTrue();

    // Batas pertemuan dan tipe berkas divalidasi.
    $this->from(route('edlink.materi.kelola', $jadwal))
        ->post(route('edlink.materi.store', $jadwal), [
            'pertemuan_ke' => 17,
            'judul' => 'Pertemuan tidak valid',
        ])
        ->assertSessionHasErrors('pertemuan_ke');

    $this->from(route('edlink.materi.kelola', $jadwal))
        ->post(route('edlink.materi.store', $jadwal), [
            'pertemuan_ke' => 2,
            'judul' => 'Berkas berbahaya',
            'file' => UploadedFile::fake()->create('virus.exe', 10),
        ])
        ->assertSessionHasErrors('file');

    $this->put(route('edlink.materi.update', $materi), [
        'pertemuan_ke' => 2,
        'judul' => 'Pengantar Basis Data (Revisi)',
        'deskripsi' => 'Diperbarui',
    ])->assertRedirect();

    expect($materi->fresh()->judul)->toBe('Pengantar Basis Data (Revisi)');
    expect($materi->fresh()->pertemuan_ke)->toBe(2);
    expect(AuditLog::where('aksi', 'materi_diperbarui')->exists())->toBeTrue();

    // Dosen lain dan mahasiswa tidak boleh mengelola materi jadwal ini.
    $this->post(route('logout'));
    $this->loginSebagai($dosenLain->user);
    $this->get(route('edlink.materi.kelola', $jadwal))->assertForbidden();
    $this->put(route('edlink.materi.update', $materi), [
        'pertemuan_ke' => 3,
        'judul' => 'Tidak boleh',
    ])->assertForbidden();
    $this->delete(route('edlink.materi.destroy', $materi))->assertForbidden();

    $this->post(route('logout'));
    $this->loginSebagai($mahasiswa->user);
    $this->post(route('edlink.materi.store', $jadwal), [
        'pertemuan_ke' => 3,
        'judul' => 'Tidak boleh',
    ])->assertForbidden();

    $this->post(route('logout'));
    $this->loginSebagai($dosen->user);
    $this->delete(route('edlink.materi.destroy', $materi))->assertRedirect();
    expect(MateriSesi::find($materi->id_materi))->toBeNull();
    expect(AuditLog::where('aksi', 'materi_dihapus')->exists())->toBeTrue();
});

test('mahasiswa hanya melihat materi dari mata kuliah yang KRS-nya disetujui', function () {
    ['dosen' => $dosen, 'jadwal' => $jadwal, 'mahasiswa' => $mahasiswa, 'prodi' => $prodi] = siapkanEdlink();
    $mahasiswaLain = buatMahasiswa($prodi);

    $this->loginSebagai($dosen->user);
    $this->post(route('edlink.materi.store', $jadwal), [
        'pertemuan_ke' => 1,
        'judul' => 'Materi Khusus Mahasiswa Terdaftar',
    ])->assertRedirect();

    $this->post(route('logout'));
    $this->loginSebagai($mahasiswa->user);
    $this->get(route('edlink.materi.index'))
        ->assertOk()
        ->assertSee('Materi Khusus Mahasiswa Terdaftar');

    $this->post(route('logout'));
    $this->loginSebagai($mahasiswaLain->user);
    $this->get(route('edlink.materi.index'))
        ->assertOk()
        ->assertDontSee('Materi Khusus Mahasiswa Terdaftar');
});

test('alur tugas EdLink: dosen membuat, mahasiswa mengumpulkan, dosen menilai', function () {
    Storage::fake('public');
    ['dosen' => $dosen, 'jadwal' => $jadwal, 'mahasiswa' => $mahasiswa, 'prodi' => $prodi] = siapkanEdlink();
    $mahasiswaLain = buatMahasiswa($prodi);
    $dosenLain = buatDosen();

    $this->loginSebagai($dosen->user);

    $this->post(route('edlink.tugas.store', $jadwal), [
        'judul' => 'Tugas ERD',
        'deskripsi' => 'Buat rancangan ERD',
        'deadline' => now()->addDay()->toDateTimeString(),
    ])->assertRedirect();

    $tugas = Tugas::where('id_jdwl', $jadwal->id_jdwl)->first();
    expect($tugas)->not->toBeNull();
    expect($tugas->judul)->toBe('Tugas ERD');
    expect(AuditLog::where('aksi', 'tugas_dibuat')->exists())->toBeTrue();

    // Tugas yang deadline-nya sudah lewat tetap tersimpan, tetapi pengumpulan ditolak.
    $this->post(route('edlink.tugas.store', $jadwal), [
        'judul' => 'Tugas Terlambat',
        'deadline' => now()->subDay()->toDateTimeString(),
    ])->assertRedirect();
    $tugasLewat = Tugas::where('judul', 'Tugas Terlambat')->firstOrFail();

    $this->post(route('logout'));
    $this->loginSebagai($mahasiswa->user);

    $this->get(route('edlink.tugas.index'))
        ->assertOk()
        ->assertSee('Tugas ERD');

    $this->get(route('edlink.tugas.show', $tugas))
        ->assertOk()
        ->assertSee('Tugas ERD');

    $this->post(route('edlink.tugas.kumpul', $tugas), [
        'file' => UploadedFile::fake()->create('jawaban.pdf', 150, 'application/pdf'),
    ])->assertRedirect();

    $pengumpulan = PengumpulanTugas::where('id_tugas', $tugas->id_tugas)->where('nim', $mahasiswa->nim)->first();
    expect($pengumpulan)->not->toBeNull();
    expect($pengumpulan->file_url)->not->toBeNull();
    expect($pengumpulan->submitted_at)->not->toBeNull();
    expect(count(Storage::disk('public')->allFiles('tugas')))->toBe(1);
    expect(AuditLog::where('aksi', 'tugas_dikumpulkan')->exists())->toBeTrue();

    $this->from(route('edlink.tugas.show', $tugasLewat))
        ->post(route('edlink.tugas.kumpul', $tugasLewat), [
            'file' => UploadedFile::fake()->create('terlambat.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasErrors('file');
    expect(PengumpulanTugas::where('id_tugas', $tugasLewat->id_tugas)->exists())->toBeFalse();

    // Mahasiswa lain tidak terdaftar tidak dapat melihat atau mengumpulkan tugas.
    $this->post(route('logout'));
    $this->loginSebagai($mahasiswaLain->user);
    $this->get(route('edlink.tugas.show', $tugas))->assertForbidden();
    $this->post(route('edlink.tugas.kumpul', $tugas), [
        'file' => UploadedFile::fake()->create('jawaban.pdf', 150, 'application/pdf'),
    ])->assertForbidden();

    $this->post(route('logout'));
    $this->loginSebagai($dosen->user);

    $this->post(route('edlink.tugas.nilai', $pengumpulan), ['nilai_tugas' => 85])->assertRedirect();
    expect($pengumpulan->fresh()->nilai_tugas)->toBe(85.0);
    expect(AuditLog::where('aksi', 'pengumpulan_tugas_dinilai')->exists())->toBeTrue();

    $this->from(route('edlink.tugas.show', $tugas))
        ->post(route('edlink.tugas.nilai', $pengumpulan), ['nilai_tugas' => 150])
        ->assertSessionHasErrors('nilai_tugas');

    // Dosen lain tidak dapat melihat detail atau menilai tugas.
    $this->post(route('logout'));
    $this->loginSebagai($dosenLain->user);
    $this->get(route('edlink.tugas.show', $tugas))->assertForbidden();
    $this->post(route('edlink.tugas.nilai', $pengumpulan), ['nilai_tugas' => 90])->assertForbidden();
    expect($pengumpulan->fresh()->nilai_tugas)->toBe(85.0);
});
