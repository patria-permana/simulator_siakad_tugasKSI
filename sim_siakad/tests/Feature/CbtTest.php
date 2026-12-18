<?php

use App\Enums\JenisUjianCbt;
use App\Enums\StatusAccKrs;
use App\Enums\StatusUjianCbt;
use App\Enums\TipeSoalCbt;
use App\Models\AuditLog;
use App\Models\Dosen;
use App\Models\HasilUjianCbt;
use App\Models\Jadwal;
use App\Models\JawabanCbt;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\OpsiSoal;
use App\Models\ProgramStudi;
use App\Models\Semester;
use App\Models\SoalCbt;
use App\Models\UjianCbt;

/**
 * @return array{prodi: ProgramStudi, mahasiswa: Mahasiswa, dosen: Dosen, jadwal: Jadwal, semester: Semester, krs: Krs}
 */
function siapkanCbt(): array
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

function buatUjianCbtBaru(Jadwal $jadwal, array $override = []): UjianCbt
{
    return UjianCbt::create(array_merge([
        'id_jdwl' => $jadwal->id_jdwl,
        'judul_ujian' => 'Kuis Basis Data',
        'jenis' => JenisUjianCbt::Kuis,
        'waktu_mulai' => now()->subMinutes(10),
        'durasi_menit' => 60,
    ], $override));
}

/**
 * @return array{0: SoalCbt, 1: OpsiSoal, 2: OpsiSoal}
 */
function buatSoalPgBaru(UjianCbt $ujian, float $bobot = 10, int $urutan = 1): array
{
    $soal = SoalCbt::create([
        'id_ujian' => $ujian->id_ujian,
        'pertanyaan' => 'Apa itu primary key?',
        'tipe' => TipeSoalCbt::PilihanGanda,
        'bobot' => $bobot,
        'urutan' => $urutan,
    ]);

    $benar = OpsiSoal::create([
        'id_soal' => $soal->id_soal,
        'label' => 'A',
        'teks' => 'Kolom unik pengidentifikasi baris',
        'is_benar' => true,
    ]);

    $salah = OpsiSoal::create([
        'id_soal' => $soal->id_soal,
        'label' => 'B',
        'teks' => 'Kolom yang boleh duplikat',
        'is_benar' => false,
    ]);

    return [$soal, $benar, $salah];
}

function buatSoalEssayBaru(UjianCbt $ujian, float $bobot = 10, int $urutan = 2): SoalCbt
{
    return SoalCbt::create([
        'id_ujian' => $ujian->id_ujian,
        'pertanyaan' => 'Jelaskan normalisasi database.',
        'tipe' => TipeSoalCbt::Essay,
        'bobot' => $bobot,
        'urutan' => $urutan,
    ]);
}

test('dosen dapat membuat ujian CBT dan menambahkan soal pilihan ganda serta essay', function () {
    ['dosen' => $dosen, 'jadwal' => $jadwal, 'mahasiswa' => $mahasiswa] = siapkanCbt();
    $dosenLain = buatDosen();

    $this->loginSebagai($dosen->user);

    $this->get(route('cbt.kelola', $jadwal))->assertOk();

    $this->post(route('cbt.store', $jadwal), [
        'judul_ujian' => 'UTS Basis Data',
        'jenis' => JenisUjianCbt::Uts->value,
        'waktu_mulai' => now()->subHour()->toDateTimeString(),
        'durasi_menit' => 90,
    ])->assertRedirect();

    $ujian = UjianCbt::where('judul_ujian', 'UTS Basis Data')->first();
    expect($ujian)->not->toBeNull();
    expect($ujian->id_jdwl)->toBe($jadwal->id_jdwl);
    expect($ujian->jenis)->toBe(JenisUjianCbt::Uts);
    expect(AuditLog::where('aksi', 'cbt_ujian_dibuat')->exists())->toBeTrue();

    $this->get(route('cbt.show', $ujian))->assertOk()->assertSee('UTS Basis Data');

    $this->post(route('cbt.soal.store', $ujian), [
        'pertanyaan' => 'Apa fungsi foreign key?',
        'tipe' => TipeSoalCbt::PilihanGanda->value,
        'bobot' => 10,
        'urutan' => 1,
        'opsi' => [
            ['teks' => 'Menjaga integritas referensial', 'is_benar' => true],
            ['teks' => 'Menghapus tabel', 'is_benar' => false],
        ],
    ])->assertRedirect();

    $soalPg = SoalCbt::where('id_ujian', $ujian->id_ujian)->where('tipe', TipeSoalCbt::PilihanGanda)->first();
    expect($soalPg)->not->toBeNull();
    expect($soalPg->opsi()->count())->toBe(2);
    expect($soalPg->opsi()->where('is_benar', true)->count())->toBe(1);
    expect($soalPg->opsi()->where('label', 'A')->first()->teks)->toBe('Menjaga integritas referensial');
    expect(AuditLog::where('aksi', 'cbt_soal_dibuat')->exists())->toBeTrue();

    // Soal pilihan ganda wajib memiliki tepat satu jawaban benar.
    $this->from(route('cbt.show', $ujian))
        ->post(route('cbt.soal.store', $ujian), [
            'pertanyaan' => 'Soal tidak valid',
            'tipe' => TipeSoalCbt::PilihanGanda->value,
            'bobot' => 10,
            'opsi' => [
                ['teks' => 'Opsi A', 'is_benar' => true],
                ['teks' => 'Opsi B', 'is_benar' => true],
            ],
        ])
        ->assertSessionHasErrors('opsi');

    $this->from(route('cbt.show', $ujian))
        ->post(route('cbt.soal.store', $ujian), [
            'pertanyaan' => 'Soal tanpa jawaban benar',
            'tipe' => TipeSoalCbt::PilihanGanda->value,
            'bobot' => 10,
            'opsi' => [
                ['teks' => 'Opsi A', 'is_benar' => false],
                ['teks' => 'Opsi B', 'is_benar' => false],
            ],
        ])
        ->assertSessionHasErrors('opsi');

    expect(SoalCbt::where('id_ujian', $ujian->id_ujian)->count())->toBe(1);

    $this->post(route('cbt.soal.store', $ujian), [
        'pertanyaan' => 'Jelaskan perbedaan DELETE dan TRUNCATE.',
        'tipe' => TipeSoalCbt::Essay->value,
        'bobot' => 15,
        'urutan' => 2,
    ])->assertRedirect();

    $soalEssay = SoalCbt::where('id_ujian', $ujian->id_ujian)->where('tipe', TipeSoalCbt::Essay)->first();
    expect($soalEssay)->not->toBeNull();
    expect($soalEssay->bobot)->toBe(15.0);
    expect($soalEssay->opsi()->count())->toBe(0);

    // Dosen lain dan mahasiswa tidak dapat mengelola ujian/soal.
    $this->post(route('logout'));
    $this->loginSebagai($dosenLain->user);
    $this->get(route('cbt.kelola', $jadwal))->assertForbidden();
    $this->post(route('cbt.store', $jadwal), [
        'judul_ujian' => 'Tidak boleh',
        'jenis' => JenisUjianCbt::Kuis->value,
        'waktu_mulai' => now()->toDateTimeString(),
        'durasi_menit' => 30,
    ])->assertForbidden();
    $this->post(route('cbt.soal.store', $ujian), [
        'pertanyaan' => 'Tidak boleh',
        'tipe' => TipeSoalCbt::Essay->value,
        'bobot' => 5,
    ])->assertForbidden();

    $this->post(route('logout'));
    $this->loginSebagai($mahasiswa->user);
    $this->get(route('cbt.kelola', $jadwal))->assertForbidden();
    $this->post(route('cbt.soal.store', $ujian), [
        'pertanyaan' => 'Tidak boleh',
        'tipe' => TipeSoalCbt::Essay->value,
        'bobot' => 5,
    ])->assertForbidden();
});

test('mahasiswa mengerjakan CBT, jawaban PG dinilai otomatis, essay dinilai dosen, dan skor akhir dihitung', function () {
    ['dosen' => $dosen, 'jadwal' => $jadwal, 'mahasiswa' => $mahasiswa, 'prodi' => $prodi] = siapkanCbt();
    $mahasiswaLain = buatMahasiswa($prodi);

    $ujian = buatUjianCbtBaru($jadwal);
    [$soalPg, $opsiBenar, $opsiSalah] = buatSoalPgBaru($ujian, 10, 1);
    $soalEssay = buatSoalEssayBaru($ujian, 10, 2);

    $this->loginSebagai($mahasiswa->user);

    $this->get(route('cbt.index'))->assertOk()->assertSee($ujian->judul_ujian);
    $this->get(route('cbt.show', $ujian))->assertOk();

    $this->post(route('cbt.kerjakan', $ujian))->assertRedirect();

    $hasil = HasilUjianCbt::where('id_ujian', $ujian->id_ujian)->where('nim', $mahasiswa->nim)->first();
    expect($hasil)->not->toBeNull();
    expect($hasil->status)->toBe(StatusUjianCbt::SedangDikerjakan);
    expect($hasil->waktu_mulai_kerja)->not->toBeNull();

    $this->get(route('cbt.hasil.show', $hasil))
        ->assertOk()
        ->assertSee('Apa itu primary key?');

    // Jawaban benar.
    $this->post(route('cbt.hasil.simpan', [$hasil, $soalPg]), ['id_opsi' => $opsiBenar->id_opsi])
        ->assertRedirect();
    $jawabanPg = JawabanCbt::where('id_hasil', $hasil->id_hasil)->where('id_soal', $soalPg->id_soal)->first();
    expect($jawabanPg->is_benar)->toBeTrue();
    expect($jawabanPg->skor)->toBe(10.0);

    // Ganti ke jawaban salah.
    $this->post(route('cbt.hasil.simpan', [$hasil, $soalPg]), ['id_opsi' => $opsiSalah->id_opsi])
        ->assertRedirect();
    $jawabanPg->refresh();
    expect(JawabanCbt::where('id_hasil', $hasil->id_hasil)->count())->toBe(1);
    expect($jawabanPg->is_benar)->toBeFalse();
    expect($jawabanPg->skor)->toBe(0.0);

    // Kembali ke jawaban benar.
    $this->post(route('cbt.hasil.simpan', [$hasil, $soalPg]), ['id_opsi' => $opsiBenar->id_opsi])
        ->assertRedirect();
    expect($jawabanPg->fresh()->skor)->toBe(10.0);

    // Jawaban essay belum memiliki skor sebelum dinilai dosen.
    $this->post(route('cbt.hasil.simpan', [$hasil, $soalEssay]), [
        'jawaban_essay' => 'Normalisasi memecah tabel menjadi bentuk yang lebih kecil.',
    ])->assertRedirect();

    $jawabanEssay = JawabanCbt::where('id_hasil', $hasil->id_hasil)->where('id_soal', $soalEssay->id_soal)->first();
    expect($jawabanEssay)->not->toBeNull();
    expect($jawabanEssay->jawaban_essay)->toContain('Normalisasi');
    expect($jawabanEssay->skor)->toBeNull();
    expect($jawabanEssay->is_benar)->toBeNull();

    // Selesai: masih ada essay belum dinilai sehingga skor akhir belum dihitung.
    $this->post(route('cbt.hasil.selesai', $hasil))->assertRedirect(route('cbt.hasil.show', $hasil));

    $hasil->refresh();
    expect($hasil->status)->toBe(StatusUjianCbt::Selesai);
    expect($hasil->skor)->toBeNull();
    expect($hasil->waktu_selesai)->not->toBeNull();
    expect(AuditLog::where('aksi', 'cbt_selesai')->exists())->toBeTrue();

    // Jawaban tidak dapat diubah setelah ujian selesai.
    $this->from(route('cbt.hasil.show', $hasil))
        ->post(route('cbt.hasil.simpan', [$hasil, $soalPg]), ['id_opsi' => $opsiSalah->id_opsi])
        ->assertSessionHasErrors('ujian');

    // Mahasiswa lain tidak dapat melihat atau menjawab hasil ini.
    $this->post(route('logout'));
    $this->loginSebagai($mahasiswaLain->user);
    $this->get(route('cbt.hasil.show', $hasil))->assertForbidden();
    $this->post(route('cbt.hasil.simpan', [$hasil, $soalPg]), ['id_opsi' => $opsiSalah->id_opsi])->assertForbidden();

    // Dosen menilai essay.
    $this->post(route('logout'));
    $this->loginSebagai($dosen->user);

    $this->get(route('cbt.show', $ujian))->assertOk();

    $this->from(route('cbt.show', $ujian))
        ->post(route('cbt.jawaban.nilai', $jawabanEssay), ['skor' => 12])
        ->assertSessionHasErrors('skor');

    $this->post(route('cbt.jawaban.nilai', $jawabanEssay), ['skor' => 8])->assertRedirect();

    $jawabanEssay->refresh();
    expect($jawabanEssay->skor)->toBe(8.0);
    expect($jawabanEssay->is_benar)->toBeTrue();
    expect(AuditLog::where('aksi', 'cbt_essay_dinilai')->exists())->toBeTrue();

    $hasil->refresh();
    expect($hasil->skor)->toBe(90.0);
    expect($hasil->status)->toBe(StatusUjianCbt::Dinilai);

    // Nilai manual dosen.
    $this->from(route('cbt.show', $ujian))
        ->post(route('cbt.hasil.nilai-manual', $hasil), ['skor' => 150])
        ->assertSessionHasErrors('skor');

    $this->post(route('cbt.hasil.nilai-manual', $hasil), ['skor' => 77.5])->assertRedirect();

    $hasil->refresh();
    expect($hasil->skor)->toBe(77.5);
    expect($hasil->status)->toBe(StatusUjianCbt::Dinilai);
    expect(AuditLog::where('aksi', 'cbt_dinilai_manual')->exists())->toBeTrue();

    // Mahasiswa tidak boleh menilai essay atau nilai manual.
    $this->post(route('logout'));
    $this->loginSebagai($mahasiswa->user);
    $this->post(route('cbt.jawaban.nilai', $jawabanEssay), ['skor' => 5])->assertForbidden();
    $this->post(route('cbt.hasil.nilai-manual', $hasil), ['skor' => 10])->assertForbidden();
});

test('CBT pilihan ganda saja langsung mendapat skor akhir setelah selesai', function () {
    ['mahasiswa' => $mahasiswa, 'dosen' => $dosen, 'jadwal' => $jadwal, 'prodi' => $prodi] = siapkanCbt();
    $ujian = buatUjianCbtBaru($jadwal, ['judul_ujian' => 'Kuis Pilihan Ganda']);

    [$soalSatu, $benarSatu] = buatSoalPgBaru($ujian, 10, 1);
    [$soalDua, $benarDua, $salahDua] = buatSoalPgBaru($ujian, 10, 2);

    $this->loginSebagai($mahasiswa->user);
    $this->post(route('cbt.kerjakan', $ujian))->assertRedirect();
    $hasil = HasilUjianCbt::where('id_ujian', $ujian->id_ujian)->where('nim', $mahasiswa->nim)->firstOrFail();

    $this->post(route('cbt.hasil.simpan', [$hasil, $soalSatu]), ['id_opsi' => $benarSatu->id_opsi])->assertRedirect();
    $this->post(route('cbt.hasil.simpan', [$hasil, $soalDua]), ['id_opsi' => $salahDua->id_opsi])->assertRedirect();

    $this->post(route('cbt.hasil.selesai', $hasil))->assertRedirect();

    $hasil->refresh();
    expect($hasil->status)->toBe(StatusUjianCbt::Dinilai);
    expect($hasil->skor)->toBe(50.0);

    $this->get(route('cbt.hasil.show', $hasil))->assertOk();

    // Hasil ujian yang sudah ada tidak dapat dihapus.
    $this->post(route('logout'));
    $this->loginSebagai($dosen->user);
    $this->from(route('cbt.show', $ujian))
        ->delete(route('cbt.destroy', $ujian))
        ->assertSessionHasErrors('ujian');
    expect(UjianCbt::find($ujian->id_ujian))->not->toBeNull();
});

test('ujian menolak peserta tidak terdaftar, waktu belum mulai, tanpa soal, dan menutup otomatis saat waktu habis', function () {
    ['mahasiswa' => $mahasiswa, 'dosen' => $dosen, 'jadwal' => $jadwal, 'prodi' => $prodi] = siapkanCbt();
    $mahasiswaLain = buatMahasiswa($prodi);

    $ujianKosong = buatUjianCbtBaru($jadwal, ['judul_ujian' => 'Tanpa Soal']);
    $ujianBelumMulai = buatUjianCbtBaru($jadwal, [
        'judul_ujian' => 'Belum Mulai',
        'waktu_mulai' => now()->addHour(),
        'durasi_menit' => 60,
    ]);
    buatSoalPgBaru($ujianBelumMulai);

    $ujianAktif = buatUjianCbtBaru($jadwal, ['judul_ujian' => 'Aktif']);
    buatSoalPgBaru($ujianAktif);

    $this->loginSebagai($mahasiswa->user);

    $this->from(route('cbt.index'))
        ->post(route('cbt.kerjakan', $ujianKosong))
        ->assertSessionHasErrors('ujian');

    $this->from(route('cbt.show', $ujianBelumMulai))
        ->post(route('cbt.kerjakan', $ujianBelumMulai))
        ->assertSessionHasErrors('ujian');

    $hasilBelum = HasilUjianCbt::where('id_ujian', $ujianBelumMulai->id_ujian)->where('nim', $mahasiswa->nim)->first();
    expect($hasilBelum->status)->toBe(StatusUjianCbt::BelumMulai);

    $this->post(route('logout'));

    // Mahasiswa tidak terdaftar pada jadwal ditolak.
    $this->loginSebagai($mahasiswaLain->user);
    $this->post(route('cbt.kerjakan', $ujianAktif))->assertForbidden();
    $this->post(route('logout'));

    // Waktu pengerjaan habis: saat membuka hasil, ujian otomatis diselesaikan.
    $this->loginSebagai($mahasiswa->user);
    $this->post(route('cbt.kerjakan', $ujianAktif))->assertRedirect();
    $hasil = HasilUjianCbt::where('id_ujian', $ujianAktif->id_ujian)->where('nim', $mahasiswa->nim)->firstOrFail();

    $hasil->update(['waktu_mulai_kerja' => now()->subMinutes(90)]);

    $this->get(route('cbt.hasil.show', $hasil))->assertOk();

    $hasil->refresh();
    expect(in_array($hasil->status, [StatusUjianCbt::Selesai, StatusUjianCbt::Dinilai], true))->toBeTrue();
    expect($hasil->waktu_selesai)->not->toBeNull();
});
