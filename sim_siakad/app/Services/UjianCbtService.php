<?php

namespace App\Services;

use App\Enums\StatusUjianCbt;
use App\Enums\TipeSoalCbt;
use App\Models\HasilUjianCbt;
use App\Models\JawabanCbt;
use App\Models\SoalCbt;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class UjianCbtService
{
    public function __construct(private AuditService $audit) {}

    public function mulai(HasilUjianCbt $hasil): HasilUjianCbt
    {
        $hasil->loadMissing('ujian.soal');
        $ujian = $hasil->ujian;
        $now = now();

        if (in_array($hasil->status, [StatusUjianCbt::Selesai, StatusUjianCbt::Dinilai], true)) {
            return $hasil;
        }

        if ($hasil->status === StatusUjianCbt::BelumMulai) {
            if ($now->lt($ujian->waktu_mulai)) {
                throw ValidationException::withMessages(['ujian' => 'Ujian belum dimulai.']);
            }

            if ($now->gt($ujian->waktuBerakhir())) {
                throw ValidationException::withMessages(['ujian' => 'Waktu ujian sudah berakhir.']);
            }

            $hasil->update([
                'status' => StatusUjianCbt::SedangDikerjakan,
                'waktu_mulai_kerja' => $now,
            ]);
        }

        return $hasil;
    }

    public function batasWaktuKerja(HasilUjianCbt $hasil): ?Carbon
    {
        if (! $hasil->waktu_mulai_kerja) {
            return null;
        }

        $hasil->loadMissing('ujian');

        return $hasil->waktu_mulai_kerja->copy()->addMinutes($hasil->ujian->durasi_menit);
    }

    public function masihMengerjakan(HasilUjianCbt $hasil): bool
    {
        if ($hasil->status !== StatusUjianCbt::SedangDikerjakan) {
            return false;
        }

        $batas = $this->batasWaktuKerja($hasil);

        return $batas !== null && now()->lte($batas);
    }

    public function simpanJawaban(HasilUjianCbt $hasil, SoalCbt $soal, ?int $idOpsi, ?string $jawabanEssay): JawabanCbt
    {
        $this->mulai($hasil);

        if ($hasil->status !== StatusUjianCbt::SedangDikerjakan) {
            throw ValidationException::withMessages(['ujian' => 'Ujian sudah selesai.']);
        }

        if (! $this->masihMengerjakan($hasil)) {
            $this->selesaikan($hasil);

            throw ValidationException::withMessages(['ujian' => 'Waktu pengerjaan ujian sudah habis.']);
        }

        if ($soal->tipe === TipeSoalCbt::PilihanGanda) {
            $opsi = $soal->opsi()->whereKey($idOpsi)->first();

            if ($idOpsi !== null && ! $opsi) {
                throw ValidationException::withMessages(['jawaban' => 'Opsi jawaban tidak valid.']);
            }

            return JawabanCbt::updateOrCreate(
                ['id_hasil' => $hasil->id_hasil, 'id_soal' => $soal->id_soal],
                [
                    'id_opsi' => $opsi?->id_opsi,
                    'jawaban_essay' => null,
                    'is_benar' => $opsi?->is_benar ?? false,
                    'skor' => $opsi?->is_benar ? $soal->bobot : 0,
                ]
            );
        }

        return JawabanCbt::updateOrCreate(
            ['id_hasil' => $hasil->id_hasil, 'id_soal' => $soal->id_soal],
            [
                'id_opsi' => null,
                'jawaban_essay' => $jawabanEssay,
                'is_benar' => null,
                'skor' => null,
            ]
        );
    }

    public function selesaikan(HasilUjianCbt $hasil): HasilUjianCbt
    {
        if (in_array($hasil->status, [StatusUjianCbt::Selesai, StatusUjianCbt::Dinilai], true)) {
            return $hasil;
        }

        $hasil->loadMissing('ujian.soal', 'jawaban');
        $hasil->update([
            'waktu_selesai' => now(),
            'status' => StatusUjianCbt::Selesai,
        ]);

        $this->hitungUlangSkor($hasil);
        $this->audit->log('cbt_selesai', $hasil, ['id_ujian' => $hasil->id_ujian, 'nim' => $hasil->nim]);

        return $hasil->refresh();
    }

    public function nilaiEssay(User $actor, JawabanCbt $jawaban, float $skor): JawabanCbt
    {
        $jawaban->loadMissing('soal', 'hasil');
        $soal = $jawaban->soal;

        if ($skor < 0 || $skor > $soal->bobot) {
            throw ValidationException::withMessages(['skor' => 'Skor essay harus antara 0 dan bobot soal ('.$soal->bobot.').']);
        }

        $jawaban->update([
            'skor' => $skor,
            'is_benar' => $skor >= ($soal->bobot / 2),
        ]);

        $this->hitungUlangSkor($jawaban->hasil);
        $this->audit->log('cbt_essay_dinilai', $jawaban, ['skor' => $skor], $actor);

        return $jawaban->refresh();
    }

    public function nilaiManual(User $actor, HasilUjianCbt $hasil, float $skor): HasilUjianCbt
    {
        if ($skor < 0 || $skor > 100) {
            throw ValidationException::withMessages(['skor' => 'Skor akhir harus antara 0 dan 100.']);
        }

        $hasil->update([
            'skor' => round($skor, 2),
            'status' => StatusUjianCbt::Dinilai,
        ]);

        $this->audit->log('cbt_dinilai_manual', $hasil, ['skor' => $hasil->skor], $actor);

        return $hasil;
    }

    /**
     * Hitung ulang skor akhir dari jawaban. Jika masih ada essay yang belum dinilai,
     * status tetap Selesai tanpa skor akhir.
     */
    public function hitungUlangSkor(HasilUjianCbt $hasil): HasilUjianCbt
    {
        $hasil->load(['ujian.soal.opsi', 'jawaban']);

        $totalBobot = (float) $hasil->ujian->soal->sum('bobot');

        $adaEssayBelumDinilai = $hasil->ujian->soal
            ->where('tipe', TipeSoalCbt::Essay)
            ->contains(function (SoalCbt $soal) use ($hasil): bool {
                $jawaban = $hasil->jawaban->firstWhere('id_soal', $soal->id_soal);

                return $jawaban === null || $jawaban->skor === null;
            });

        if ($adaEssayBelumDinilai) {
            $hasil->update(['skor' => null, 'status' => StatusUjianCbt::Selesai]);

            return $hasil;
        }

        $totalSkor = (float) $hasil->jawaban->sum(fn (JawabanCbt $jawaban): float => (float) ($jawaban->skor ?? 0));
        $skorAkhir = $totalBobot > 0 ? round(($totalSkor / $totalBobot) * 100, 2) : 0.0;

        $hasil->update([
            'skor' => $skorAkhir,
            'status' => StatusUjianCbt::Dinilai,
        ]);

        return $hasil;
    }
}
