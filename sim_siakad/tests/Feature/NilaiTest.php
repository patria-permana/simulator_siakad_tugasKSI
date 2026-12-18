<?php

use App\Enums\JenisKegiatanKalender;
use App\Enums\StatusAccKrs;
use App\Models\AuditLog;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Khs;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\Mahasiswa;
use App\Models\Nilai;
use App\Models\ProgramStudi;
use App\Models\Semester;
use App\Services\GradeService;
use App\Services\NilaiService;
use Illuminate\Validation\ValidationException;

/**
 * @return array{prodi: ProgramStudi, mahasiswa: Mahasiswa, dosen: Dosen, jadwal: Jadwal, krs: Krs, detail: KrsDetail, semester: Semester}
 */
function siapkanNilai(bool $bukaJendela = true, StatusAccKrs $statusKrs = StatusAccKrs::Disetujui): array
{
    $prodi = buatProdi();
    $mahasiswa = buatMahasiswa($prodi);
    $dosen = buatDosen($prodi);
    $kelas = buatKelas($prodi);
    $ruang = buatRuangan();
    $mk = buatMataKuliah($prodi, ['sks' => 3]);
    $semester = buatSemester(true);
    $jadwal = buatJadwal($mk, $dosen, $kelas, $semester, $ruang);
    $krs = buatKrs($mahasiswa, $semester, $statusKrs);
    $detail = tambahDetailKrs($krs, $jadwal);

    if ($bukaJendela) {
        buatKalender($semester, JenisKegiatanKalender::InputNilai);
    }

    return compact('prodi', 'mahasiswa', 'dosen', 'jadwal', 'krs', 'detail', 'semester');
}

test('halaman nilai menampilkan aturan bobot dan skala nilai kampus', function () {
    ['dosen' => $dosen, 'jadwal' => $jadwal] = siapkanNilai();
    $admin = buatUserDenganRole('admin_akademik');

    $this->loginSebagai($dosen->user);

    $this->get(route('nilai.index'))
        ->assertOk()
        ->assertSee('Ketentuan Penilaian Kampus')
        ->assertSee('Tugas 20%')
        ->assertSee('UTS 35%')
        ->assertSee('UAS 45%');

    $this->get(route('nilai.input', $jadwal))
        ->assertOk()
        ->assertSee('Bobot: Tugas 20%')
        ->assertSee('UTS 35%')
        ->assertSee('UAS 45%')
        ->assertSee('A &ge; 85', false)
        ->assertSee('E &ge; 0 (0.00)', false);

    $this->post(route('logout'));

    $this->loginSebagai($admin);

    $this->get(route('nilai.index'))
        ->assertOk()
        ->assertSee('Ketentuan Penilaian Kampus');

    $this->get(route('nilai.kelola', $jadwal))
        ->assertOk()
        ->assertSee('Skala: A &ge; 85', false)
        ->assertSee('E &lt; 40', false);
});

test('nilai akhir dihitung dari bobot kampus dan hanya lengkap bila tiga komponen terisi', function () {
    ['dosen' => $dosen, 'jadwal' => $jadwal, 'detail' => $detail] = siapkanNilai();

    $this->loginSebagai($dosen->user);

    $this->post(route('nilai.simpan', $jadwal), [
        'nilai' => [
            $detail->id_krs_detail => [
                'nilai_tugas' => 80,
                'nilai_uts' => 70,
                'nilai_uas' => 90,
            ],
        ],
    ])->assertRedirect();

    $nilai = Nilai::where('id_krs_detail', $detail->id_krs_detail)->first();
    expect($nilai)->not->toBeNull();
    expect($nilai->nilai_akhir)->toBe(81.0);
    expect($nilai->nilai_huruf)->toBe('A-');
    expect($nilai->updated_by)->toBe($dosen->user->id_user);
    expect(AuditLog::where('aksi', 'nilai_disimpan')->exists())->toBeTrue();

    $this->post(route('nilai.simpan', $jadwal), [
        'nilai' => [
            $detail->id_krs_detail => [
                'nilai_tugas' => 80,
                'nilai_uts' => 70,
                'nilai_uas' => null,
            ],
        ],
    ])->assertRedirect();

    $nilai->refresh();
    expect($nilai->nilai_akhir)->toBeNull();
    expect($nilai->nilai_huruf)->toBeNull();
    expect($nilai->komponenLengkap())->toBeFalse();

    $this->post(route('nilai.simpan', $jadwal), [
        'nilai' => [
            $detail->id_krs_detail => [
                'nilai_tugas' => 100,
                'nilai_uts' => 90,
                'nilai_uas' => 80,
            ],
        ],
    ])->assertRedirect();

    expect($nilai->fresh()->nilai_akhir)->toBe(87.5);
    expect($nilai->fresh()->nilai_huruf)->toBe('A');
});

test('input nilai ditolak di luar jendela Input_Nilai atau bila KRS belum disetujui', function () {
    ['dosen' => $dosen, 'jadwal' => $jadwal, 'detail' => $detail] = siapkanNilai(bukaJendela: false);

    $this->loginSebagai($dosen->user);

    $this->from(route('nilai.input', $jadwal))
        ->post(route('nilai.simpan', $jadwal), [
            'nilai' => [
                $detail->id_krs_detail => ['nilai_tugas' => 80, 'nilai_uts' => 70, 'nilai_uas' => 90],
            ],
        ])
        ->assertSessionHasErrors('nilai');

    expect(Nilai::count())->toBe(0);

    $this->post(route('logout'));

    ['dosen' => $dosenDua, 'jadwal' => $jadwalDua, 'detail' => $detailDua] = siapkanNilai(bukaJendela: true, statusKrs: StatusAccKrs::Draft);

    $this->loginSebagai($dosenDua->user);

    // Detail KRS yang belum disetujui tidak ikut diproses dan tidak tersimpan.
    $this->post(route('nilai.simpan', $jadwalDua), [
        'nilai' => [
            $detailDua->id_krs_detail => ['nilai_tugas' => 80, 'nilai_uts' => 70, 'nilai_uas' => 90],
        ],
    ])->assertRedirect();

    expect(Nilai::where('id_krs_detail', $detailDua->id_krs_detail)->exists())->toBeFalse();
    expect(fn () => app(NilaiService::class)->simpan($dosenDua->user, $detailDua, [
        'nilai_tugas' => 80,
        'nilai_uts' => 70,
        'nilai_uas' => 90,
    ]))->toThrow(ValidationException::class);
});

test('dosen lain tidak dapat mengakses atau menginput nilai jadwal yang bukan diampunya', function () {
    ['dosen' => $dosen, 'jadwal' => $jadwal, 'detail' => $detail] = siapkanNilai();
    $dosenLain = buatDosen();

    $this->loginSebagai($dosenLain->user);

    $this->get(route('nilai.input', $jadwal))->assertForbidden();
    $this->post(route('nilai.simpan', $jadwal), [
        'nilai' => [
            $detail->id_krs_detail => ['nilai_tugas' => 80, 'nilai_uts' => 70, 'nilai_uas' => 90],
        ],
    ])->assertForbidden();
});

test('nilai terkunci tidak dapat diubah dosen dan dapat dibuka kembali oleh admin', function () {
    ['dosen' => $dosen, 'jadwal' => $jadwal, 'detail' => $detail] = siapkanNilai();
    $admin = buatUserDenganRole('admin_akademik');

    $this->loginSebagai($dosen->user);
    $this->post(route('nilai.simpan', $jadwal), [
        'nilai' => [
            $detail->id_krs_detail => ['nilai_tugas' => 80, 'nilai_uts' => 70, 'nilai_uas' => 90],
        ],
    ])->assertRedirect();

    $nilai = Nilai::where('id_krs_detail', $detail->id_krs_detail)->firstOrFail();

    $this->post(route('nilai.lock', $nilai))->assertForbidden();

    $this->post(route('logout'));
    $this->loginSebagai($admin);

    $this->post(route('nilai.lock', $nilai))->assertRedirect();
    expect($nilai->fresh()->is_locked)->toBeTrue();
    expect(AuditLog::where('aksi', 'nilai_dikunci')->exists())->toBeTrue();

    $this->post(route('logout'));
    $this->loginSebagai($dosen->user);

    $this->from(route('nilai.input', $jadwal))
        ->post(route('nilai.simpan', $jadwal), [
            'nilai' => [
                $detail->id_krs_detail => ['nilai_tugas' => 100, 'nilai_uts' => 100, 'nilai_uas' => 100],
            ],
        ])
        ->assertSessionHasErrors('nilai');

    expect($nilai->fresh()->nilai_akhir)->toBe(81.0);

    $this->post(route('logout'));
    $this->loginSebagai($admin);

    $this->post(route('nilai.unlock', $nilai))->assertRedirect();
    expect($nilai->fresh()->is_locked)->toBeFalse();
    expect(AuditLog::where('aksi', 'nilai_dibuka_kuncinya')->exists())->toBeTrue();

    $this->post(route('logout'));
    $this->loginSebagai($dosen->user);

    $this->post(route('nilai.simpan', $jadwal), [
        'nilai' => [
            $detail->id_krs_detail => ['nilai_tugas' => 100, 'nilai_uts' => 100, 'nilai_uas' => 100],
        ],
    ])->assertRedirect();

    expect($nilai->fresh()->nilai_akhir)->toBe(100.0);
    expect($nilai->fresh()->nilai_huruf)->toBe('A');
});

test('nilai tersembunyi dari mahasiswa sampai dirilis dan rilis menghitung KHS', function () {
    ['mahasiswa' => $mahasiswa, 'dosen' => $dosen, 'jadwal' => $jadwal, 'detail' => $detail, 'semester' => $semester, 'krs' => $krs] = siapkanNilai();
    $admin = buatUserDenganRole('admin_akademik');

    $mahasiswaLain = buatMahasiswa($mahasiswa->prodi);
    $krsLain = buatKrs($mahasiswaLain, $semester, StatusAccKrs::Disetujui);
    $detailLain = tambahDetailKrs($krsLain, $jadwal);

    $this->loginSebagai($dosen->user);
    $this->post(route('nilai.simpan', $jadwal), [
        'nilai' => [
            $detail->id_krs_detail => ['nilai_tugas' => 80, 'nilai_uts' => 70, 'nilai_uas' => 90],
            $detailLain->id_krs_detail => ['nilai_tugas' => 70, 'nilai_uts' => 70, 'nilai_uas' => null],
        ],
    ])->assertRedirect();

    $nilai = Nilai::where('id_krs_detail', $detail->id_krs_detail)->firstOrFail();
    $nilaiLain = Nilai::where('id_krs_detail', $detailLain->id_krs_detail)->firstOrFail();

    // Sebelum dirilis mahasiswa belum melihat nilai dan belum memiliki KHS.
    $this->post(route('logout'));
    $this->loginSebagai($mahasiswa->user);

    $this->get(route('nilai.index'))->assertForbidden();
    $this->get(route('akademik.khs.index'))->assertOk();
    expect(Khs::where('nim', $mahasiswa->nim)->exists())->toBeFalse();

    $this->get(route('akademik.krs.show', $krs))
        ->assertOk()
        ->assertSee('Belum dirilis')
        ->assertDontSee('A-');

    // Admin tidak dapat merilis nilai yang belum lengkap.
    $this->post(route('logout'));
    $this->loginSebagai($admin);

    $this->from(route('nilai.kelola', $jadwal))
        ->post(route('nilai.release', $nilaiLain))
        ->assertSessionHasErrors('nilai');
    expect($nilaiLain->fresh()->is_released)->toBeFalse();

    // Rilis nilai lengkap.
    $this->post(route('nilai.release', $nilai))->assertRedirect();

    $nilai->refresh();
    expect($nilai->is_released)->toBeTrue();
    expect($nilai->released_at)->not->toBeNull();
    expect($nilai->released_by)->toBe($admin->id_user);
    expect(AuditLog::where('aksi', 'nilai_dirilis')->exists())->toBeTrue();

    $khs = Khs::where('nim', $mahasiswa->nim)->where('id_semester', $semester->id_semester)->first();
    expect($khs)->not->toBeNull();
    expect($khs->total_sks)->toBe(3);
    expect($khs->ips)->toBe(3.75);
    expect($khs->ipk)->toBe(3.75);

    // Setelah dirilis nilai tampil di KHS dan detail KRS mahasiswa.
    $this->post(route('logout'));
    $this->loginSebagai($mahasiswa->user);

    $this->get(route('akademik.khs.show', $khs))
        ->assertOk()
        ->assertSee('A-')
        ->assertSee('81.00');

    $this->get(route('akademik.krs.show', $krs))
        ->assertOk()
        ->assertSee('A-')
        ->assertDontSee('Belum dirilis');

    // Mahasiswa lain tidak dapat melihat KHS milik mahasiswa ini.
    $this->post(route('logout'));
    $this->loginSebagai($mahasiswaLain->user);
    $this->get(route('akademik.khs.show', $khs))->assertForbidden();
});

test('rilis semua nilai pada jadwal merilis nilai lengkap dan menghitung KHS tiap mahasiswa', function () {
    ['mahasiswa' => $mahasiswa, 'dosen' => $dosen, 'jadwal' => $jadwal, 'detail' => $detail, 'semester' => $semester, 'prodi' => $prodi] = siapkanNilai();
    $admin = buatUserDenganRole('admin_akademik');

    $mahasiswaDua = buatMahasiswa($prodi);
    $krsDua = buatKrs($mahasiswaDua, $semester, StatusAccKrs::Disetujui);
    $detailDua = tambahDetailKrs($krsDua, $jadwal);

    $this->loginSebagai($dosen->user);
    $this->post(route('nilai.simpan', $jadwal), [
        'nilai' => [
            $detail->id_krs_detail => ['nilai_tugas' => 90, 'nilai_uts' => 85, 'nilai_uas' => 80],
            $detailDua->id_krs_detail => ['nilai_tugas' => 60, 'nilai_uts' => 55, 'nilai_uas' => 50],
        ],
    ])->assertRedirect();

    $this->post(route('logout'));
    $this->loginSebagai($admin);

    $this->post(route('nilai.release-all', $jadwal))
        ->assertRedirect()
        ->assertSessionHas('status');

    expect(Nilai::where('is_released', true)->count())->toBe(2);
    expect(Khs::where('nim', $mahasiswa->nim)->exists())->toBeTrue();
    expect(Khs::where('nim', $mahasiswaDua->nim)->exists())->toBeTrue();
    expect(AuditLog::where('aksi', 'nilai_jadwal_dirilis')->exists())->toBeTrue();
});

test('skala konversi nilai kampus sesuai ketentuan', function () {
    $grade = app(GradeService::class);

    expect($grade->hitungNilaiAkhir(80.0, 70.0, 90.0))->toBe(81.0);
    expect($grade->hitungNilaiAkhir(80.0, 70.0, null))->toBeNull();

    $harapan = [
        [100.0, 'A', 4.0],
        [85.0, 'A', 4.0],
        [84.99, 'A-', 3.75],
        [80.0, 'A-', 3.75],
        [79.99, 'B+', 3.5],
        [75.0, 'B+', 3.5],
        [74.99, 'B', 3.0],
        [70.0, 'B', 3.0],
        [69.99, 'B-', 2.75],
        [65.0, 'B-', 2.75],
        [64.99, 'C+', 2.5],
        [60.0, 'C+', 2.5],
        [59.99, 'C', 2.0],
        [55.0, 'C', 2.0],
        [54.99, 'D', 1.0],
        [40.0, 'D', 1.0],
        [39.99, 'E', 0.0],
        [0.0, 'E', 0.0],
    ];

    foreach ($harapan as [$akhir, $huruf, $bobot]) {
        expect($grade->konversiHuruf($akhir))->toBe($huruf);
        expect($grade->bobotHuruf($huruf))->toBe($bobot);
    }

    expect($grade->konversiHuruf(null))->toBeNull();
    expect($grade->bobotHuruf(null))->toBe(0.0);
});

test('KHS dan IPK kumulatif menghitung seluruh SKS termasuk nilai E pada penyebut', function () {
    $prodi = buatProdi();
    $mahasiswa = buatMahasiswa($prodi);
    $dosen = buatDosen($prodi);
    $kelas = buatKelas($prodi);
    $ruang = buatRuangan();
    $semesterSatu = buatSemester(false);
    $semesterDua = buatSemester(true);

    buatKalender($semesterSatu, JenisKegiatanKalender::InputNilai);
    buatKalender($semesterDua, JenisKegiatanKalender::InputNilai);

    $mkA = buatMataKuliah($prodi, ['kode_mk' => 'MKA', 'sks' => 3]);
    $mkB = buatMataKuliah($prodi, ['kode_mk' => 'MKB', 'sks' => 2]);
    $mkC = buatMataKuliah($prodi, ['kode_mk' => 'MKC', 'sks' => 3]);
    $mkD = buatMataKuliah($prodi, ['kode_mk' => 'MKD', 'sks' => 2]);

    $jadwalA = buatJadwal($mkA, $dosen, $kelas, $semesterSatu, $ruang);
    $jadwalB = buatJadwal($mkB, $dosen, $kelas, $semesterSatu, $ruang, ['hari' => 'Selasa']);
    $jadwalC = buatJadwal($mkC, $dosen, $kelas, $semesterDua, $ruang, ['hari' => 'Rabu']);
    $jadwalD = buatJadwal($mkD, $dosen, $kelas, $semesterDua, $ruang, ['hari' => 'Kamis']);

    $krsSatu = buatKrs($mahasiswa, $semesterSatu, StatusAccKrs::Disetujui);
    $detailA = tambahDetailKrs($krsSatu, $jadwalA);
    $detailB = tambahDetailKrs($krsSatu, $jadwalB);

    $krsDua = buatKrs($mahasiswa, $semesterDua, StatusAccKrs::Disetujui);
    $detailC = tambahDetailKrs($krsDua, $jadwalC);
    $detailD = tambahDetailKrs($krsDua, $jadwalD);

    $nilaiService = app(NilaiService::class);
    $admin = buatUserDenganRole('admin_akademik');

    // Semester 1: A (4.00) 3 SKS dan B (3.00) 2 SKS -> mutu 18 / 5 SKS = IPS 3.60.
    $nilaiService->simpan($admin, $detailA, ['nilai_tugas' => 100, 'nilai_uts' => 100, 'nilai_uas' => 100]);
    $nilaiService->simpan($admin, $detailB, ['nilai_tugas' => 70, 'nilai_uts' => 70, 'nilai_uas' => 70]);
    $nilaiService->release($detailA->nilai()->first(), $admin);
    $nilaiService->release($detailB->nilai()->first(), $admin);

    $khsSatu = Khs::where('nim', $mahasiswa->nim)->where('id_semester', $semesterSatu->id_semester)->firstOrFail();
    expect($khsSatu->total_sks)->toBe(5);
    expect($khsSatu->ips)->toBe(3.6);
    expect($khsSatu->ipk)->toBe(3.6);

    // Semester 2: E (0.00) 3 SKS dan A (4.00) 2 SKS -> mutu 8 / 5 SKS = IPS 1.60.
    // IPK kumulatif = (18 + 8) / (5 + 5) = 2.60; SKS nilai E tetap masuk penyebut.
    $nilaiService->simpan($admin, $detailC, ['nilai_tugas' => 30, 'nilai_uts' => 30, 'nilai_uas' => 30]);
    $nilaiService->simpan($admin, $detailD, ['nilai_tugas' => 100, 'nilai_uts' => 100, 'nilai_uas' => 100]);
    $nilaiService->release($detailC->nilai()->first(), $admin);
    $nilaiService->release($detailD->nilai()->first(), $admin);

    $khsDua = Khs::where('nim', $mahasiswa->nim)->where('id_semester', $semesterDua->id_semester)->firstOrFail();
    expect($khsDua->total_sks)->toBe(5);
    expect($khsDua->ips)->toBe(1.6);
    expect($khsDua->ipk)->toBe(2.6);
    expect($detailC->nilai()->first()->nilai_huruf)->toBe('E');

    // KHS semester 1 tetap konsisten setelah semester 2 dirilis.
    expect($khsSatu->fresh()->ipk)->toBe(3.6);
});
