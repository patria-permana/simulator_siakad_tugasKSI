<?php

namespace Database\Seeders;

use App\Enums\JenisUjianCbt;
use App\Enums\StatusAccKrs;
use App\Enums\StatusAmbil;
use App\Enums\TipeSoalCbt;
use App\Models\Jadwal;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\MateriSesi;
use App\Models\Nilai;
use App\Models\OpsiSoal;
use App\Models\Presensi;
use App\Models\Semester;
use App\Models\SoalCbt;
use App\Models\Tugas;
use App\Models\UjianCbt;
use App\Models\User;
use App\Services\GradeService;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public static ?Jadwal $jadwalSd = null;

    public static ?Jadwal $jadwalBd = null;

    public static ?Jadwal $jadwalPdLalu = null;

    public static ?Semester $semesterAktif = null;

    public static ?Semester $semesterLalu = null;

    public static ?User $userAdmin = null;

    public function run(GradeService $grade): void
    {
        $jadwalSd = self::$jadwalSd ?? Jadwal::query()->where('kode_mk', 'TI201')->firstOrFail();
        $jadwalBd = self::$jadwalBd ?? Jadwal::query()->where('kode_mk', 'TI301')->firstOrFail();
        $jadwalPdLalu = self::$jadwalPdLalu ?? Jadwal::query()->where('kode_mk', 'TI101')->firstOrFail();
        $semesterAktif = self::$semesterAktif ?? Semester::aktif();
        $semesterLalu = self::$semesterLalu ?? Semester::query()->where('is_active', false)->firstOrFail();
        $admin = self::$userAdmin;

        $jadwalSim = Jadwal::query()->where('kode_mk', 'SI201')->where('id_semester', $semesterAktif->id_semester)->firstOrFail();

        // KRS semester lalu untuk 2301001 dengan nilai sudah dirilis.
        $krsLalu = Krs::create([
            'kode_krs' => 'KRS-'.$semesterLalu->id_semester.'-2301001',
            'nim' => '2301001',
            'id_semester' => $semesterLalu->id_semester,
            'tanggal_pengisian' => now()->subDays(170)->toDateString(),
            'status_acc' => StatusAccKrs::Disetujui,
            'nidn_pa' => '1001',
        ]);

        $detailLalu = KrsDetail::create([
            'kode_krs' => $krsLalu->kode_krs,
            'id_jdwl' => $jadwalPdLalu->id_jdwl,
            'status_ambil' => StatusAmbil::Baru,
        ]);

        $nilaiLalu = Nilai::create([
            'id_krs_detail' => $detailLalu->id_krs_detail,
            'nilai_tugas' => 90,
            'nilai_uts' => 88,
            'nilai_uas' => 92,
            'nilai_akhir' => $grade->hitungNilaiAkhir(90, 88, 92),
            'nilai_huruf' => $grade->konversiHuruf($grade->hitungNilaiAkhir(90, 88, 92)),
            'is_locked' => true,
            'updated_by' => $admin?->id_user,
            'is_released' => true,
            'released_at' => now()->subDays(140),
            'released_by' => $admin?->id_user,
        ]);

        // KRS semester aktif 2301001 (Disetujui) dengan campuran nilai dirilis & belum dirilis.
        $krsAktif1 = Krs::create([
            'kode_krs' => 'KRS-'.$semesterAktif->id_semester.'-2301001',
            'nim' => '2301001',
            'id_semester' => $semesterAktif->id_semester,
            'tanggal_pengisian' => now()->subDays(3)->toDateString(),
            'status_acc' => StatusAccKrs::Disetujui,
            'nidn_pa' => '1001',
        ]);

        $detailSd = KrsDetail::create([
            'kode_krs' => $krsAktif1->kode_krs,
            'id_jdwl' => $jadwalSd->id_jdwl,
            'status_ambil' => StatusAmbil::Mengulang,
        ]);
        $detailBd = KrsDetail::create([
            'kode_krs' => $krsAktif1->kode_krs,
            'id_jdwl' => $jadwalBd->id_jdwl,
            'status_ambil' => StatusAmbil::Baru,
        ]);

        Nilai::create([
            'id_krs_detail' => $detailSd->id_krs_detail,
            'nilai_tugas' => 85,
            'nilai_uts' => 80,
            'nilai_uas' => 88,
            'nilai_akhir' => $grade->hitungNilaiAkhir(85, 80, 88),
            'nilai_huruf' => $grade->konversiHuruf($grade->hitungNilaiAkhir(85, 80, 88)),
            'is_locked' => false,
            'updated_by' => $admin?->id_user,
            'is_released' => true,
            'released_at' => now()->subDay(),
            'released_by' => $admin?->id_user,
        ]);

        Nilai::create([
            'id_krs_detail' => $detailBd->id_krs_detail,
            'nilai_tugas' => 75,
            'nilai_uts' => 70,
            'nilai_uas' => 80,
            'nilai_akhir' => $grade->hitungNilaiAkhir(75, 70, 80),
            'nilai_huruf' => $grade->konversiHuruf($grade->hitungNilaiAkhir(75, 70, 80)),
            'is_locked' => false,
            'updated_by' => $admin?->id_user,
            'is_released' => false,
        ]);

        // KRS 2401002 masih Diajukan.
        $krsAktif2 = Krs::create([
            'kode_krs' => 'KRS-'.$semesterAktif->id_semester.'-2401002',
            'nim' => '2401002',
            'id_semester' => $semesterAktif->id_semester,
            'tanggal_pengisian' => now()->subDays(2)->toDateString(),
            'status_acc' => StatusAccKrs::Diajukan,
            'nidn_pa' => '1001',
        ]);
        KrsDetail::create([
            'kode_krs' => $krsAktif2->kode_krs,
            'id_jdwl' => $jadwalSd->id_jdwl,
            'status_ambil' => StatusAmbil::Baru,
        ]);

        // KRS 2402003 Disetujui.
        $krsAktif3 = Krs::create([
            'kode_krs' => 'KRS-'.$semesterAktif->id_semester.'-2402003',
            'nim' => '2402003',
            'id_semester' => $semesterAktif->id_semester,
            'tanggal_pengisian' => now()->subDays(4)->toDateString(),
            'status_acc' => StatusAccKrs::Disetujui,
            'nidn_pa' => '1003',
        ]);
        KrsDetail::create([
            'kode_krs' => $krsAktif3->kode_krs,
            'id_jdwl' => $jadwalSim->id_jdwl,
            'status_ambil' => StatusAmbil::Baru,
        ]);

        $grade->hitungKhs($krsAktif1->mahasiswa, $krsAktif1);
        $grade->hitungKhs($krsLalu->mahasiswa, $krsLalu);

        // Presensi contoh.
        foreach ([1, 2] as $pertemuan) {
            Presensi::create([
                'id_jdwl' => $jadwalSd->id_jdwl,
                'nim' => '2301001',
                'pertemuan_ke' => $pertemuan,
                'tanggal' => now()->subDays(7 - $pertemuan),
                'status_kehadiran' => 'Hadir',
            ]);
        }

        // Materi & tugas EdLink.
        MateriSesi::create([
            'id_jdwl' => $jadwalSd->id_jdwl,
            'pertemuan_ke' => 1,
            'judul' => 'Pengenalan Struktur Data',
            'deskripsi' => 'Konsep dasar array, linked list, stack, dan queue.',
        ]);
        MateriSesi::create([
            'id_jdwl' => $jadwalSd->id_jdwl,
            'pertemuan_ke' => 2,
            'judul' => 'Implementasi Linked List',
            'deskripsi' => 'Implementasi singly linked list menggunakan bahasa pemrograman.',
        ]);

        Tugas::create([
            'id_jdwl' => $jadwalSd->id_jdwl,
            'judul' => 'Tugas 1: Implementasi Stack',
            'deskripsi' => 'Buat program implementasi stack dengan operasi push, pop, dan peek.',
            'deadline' => now()->addDays(7),
        ]);
        Tugas::create([
            'id_jdwl' => $jadwalBd->id_jdwl,
            'judul' => 'Tugas 1: Perancangan ERD',
            'deskripsi' => 'Rancang ERD untuk sistem perpustakaan sederhana.',
            'deadline' => now()->addDays(10),
        ]);

        // CBT contoh untuk Struktur Data.
        $ujianSd = UjianCbt::create([
            'id_jdwl' => $jadwalSd->id_jdwl,
            'judul_ujian' => 'Kuis 1 Struktur Data',
            'jenis' => JenisUjianCbt::Kuis,
            'waktu_mulai' => now()->subMinutes(10),
            'durasi_menit' => 60,
        ]);

        $soal1 = SoalCbt::create([
            'id_ujian' => $ujianSd->id_ujian,
            'pertanyaan' => 'Struktur data yang menerapkan prinsip LIFO adalah...',
            'tipe' => TipeSoalCbt::PilihanGanda,
            'bobot' => 1,
            'urutan' => 1,
        ]);
        foreach ([
            ['A', 'Queue', false],
            ['B', 'Stack', true],
            ['C', 'Linked List', false],
            ['D', 'Graph', false],
        ] as [$label, $teks, $benar]) {
            OpsiSoal::create(['id_soal' => $soal1->id_soal, 'label' => $label, 'teks' => $teks, 'is_benar' => $benar]);
        }

        $soal2 = SoalCbt::create([
            'id_ujian' => $ujianSd->id_ujian,
            'pertanyaan' => 'Operasi menambahkan elemen ke akhir queue disebut...',
            'tipe' => TipeSoalCbt::PilihanGanda,
            'bobot' => 1,
            'urutan' => 2,
        ]);
        foreach ([
            ['A', 'Enqueue', true],
            ['B', 'Dequeue', false],
            ['C', 'Push', false],
            ['D', 'Pop', false],
        ] as [$label, $teks, $benar]) {
            OpsiSoal::create(['id_soal' => $soal2->id_soal, 'label' => $label, 'teks' => $teks, 'is_benar' => $benar]);
        }

        SoalCbt::create([
            'id_ujian' => $ujianSd->id_ujian,
            'pertanyaan' => 'Jelaskan perbedaan stack dan queue beserta contoh penggunaannya.',
            'tipe' => TipeSoalCbt::Essay,
            'bobot' => 2,
            'urutan' => 3,
        ]);

        // CBT contoh untuk Basis Data (belum dimulai).
        $ujianBd = UjianCbt::create([
            'id_jdwl' => $jadwalBd->id_jdwl,
            'judul_ujian' => 'Kuis 1 Basis Data',
            'jenis' => JenisUjianCbt::Kuis,
            'waktu_mulai' => now()->addDay(),
            'durasi_menit' => 45,
        ]);

        $soalBd = SoalCbt::create([
            'id_ujian' => $ujianBd->id_ujian,
            'pertanyaan' => 'Perintah SQL untuk menampilkan data dari tabel adalah...',
            'tipe' => TipeSoalCbt::PilihanGanda,
            'bobot' => 1,
            'urutan' => 1,
        ]);
        foreach ([
            ['A', 'SELECT', true],
            ['B', 'INSERT', false],
            ['C', 'UPDATE', false],
            ['D', 'DELETE', false],
        ] as [$label, $teks, $benar]) {
            OpsiSoal::create(['id_soal' => $soalBd->id_soal, 'label' => $label, 'teks' => $teks, 'is_benar' => $benar]);
        }
    }
}
