<?php

namespace App\Services;

use App\Enums\JenisKegiatanKalender;
use App\Enums\StatusAccKrs;
use App\Models\Jadwal;
use App\Models\KalenderAkademik;
use App\Models\KrsDetail;
use App\Models\Nilai;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NilaiService
{
    public function __construct(
        private AuditService $audit,
        private GradeService $grade,
    ) {}

    /**
     * @param  array{nilai_tugas?: float|string|null, nilai_uts?: float|string|null, nilai_uas?: float|string|null}  $data
     */
    public function simpan(User $actor, KrsDetail $detail, array $data): Nilai
    {
        $detail->loadMissing(['krs', 'jadwal']);

        if ($detail->krs->status_acc !== StatusAccKrs::Disetujui) {
            throw ValidationException::withMessages(['nilai' => 'Nilai hanya dapat diinput untuk KRS yang sudah disetujui.']);
        }

        if (! KalenderAkademik::sedangBerlangsung((int) $detail->krs->id_semester, JenisKegiatanKalender::InputNilai)) {
            throw ValidationException::withMessages(['nilai' => 'Saat ini di luar jadwal input nilai yang dibuka admin akademik.']);
        }

        $nilai = Nilai::firstOrNew(['id_krs_detail' => $detail->id_krs_detail]);

        if ($nilai->exists && $nilai->is_locked) {
            throw ValidationException::withMessages(['nilai' => 'Nilai sudah dikunci dan tidak dapat diubah.']);
        }

        $tugas = $this->angka($data['nilai_tugas'] ?? null);
        $uts = $this->angka($data['nilai_uts'] ?? null);
        $uas = $this->angka($data['nilai_uas'] ?? null);

        $akhir = $this->grade->hitungNilaiAkhir($tugas, $uts, $uas);
        $huruf = $this->grade->konversiHuruf($akhir);

        $lama = $nilai->exists ? $nilai->only(['nilai_tugas', 'nilai_uts', 'nilai_uas', 'nilai_akhir', 'nilai_huruf']) : null;

        $nilai->fill([
            'nilai_tugas' => $tugas,
            'nilai_uts' => $uts,
            'nilai_uas' => $uas,
            'nilai_akhir' => $akhir,
            'nilai_huruf' => $huruf,
            'updated_by' => $actor->id_user,
        ]);
        $nilai->save();

        if ($nilai->is_released) {
            $this->grade->hitungKhs($detail->krs->mahasiswa, $detail->krs);
        }

        $this->audit->log('nilai_disimpan', $nilai, [
            'sebelum' => $lama,
            'sesudah' => $nilai->only(['nilai_tugas', 'nilai_uts', 'nilai_uas', 'nilai_akhir', 'nilai_huruf']),
        ], $actor);

        return $nilai;
    }

    public function kunci(Nilai $nilai, User $actor): Nilai
    {
        if (! $nilai->is_locked) {
            $nilai->update(['is_locked' => true]);
            $this->audit->log('nilai_dikunci', $nilai, [], $actor);
        }

        return $nilai;
    }

    public function bukaKunci(Nilai $nilai, User $actor): Nilai
    {
        if ($nilai->is_locked) {
            $nilai->update(['is_locked' => false]);
            $this->audit->log('nilai_dibuka_kuncinya', $nilai, [], $actor);
        }

        return $nilai;
    }

    public function release(Nilai $nilai, User $actor): Nilai
    {
        if ($nilai->nilai_huruf === null) {
            throw ValidationException::withMessages(['nilai' => 'Nilai belum lengkap sehingga belum dapat dirilis.']);
        }

        if ($nilai->is_released) {
            return $nilai;
        }

        $nilai->update([
            'is_released' => true,
            'released_at' => now(),
            'released_by' => $actor->id_user,
        ]);

        $nilai->loadMissing('krsDetail.krs.mahasiswa');
        $detail = $nilai->krsDetail;
        $krs = $detail?->krs;

        if ($krs) {
            $this->grade->hitungKhs($krs->mahasiswa, $krs);
        }

        $this->audit->log('nilai_dirilis', $nilai, [
            'nilai_akhir' => $nilai->nilai_akhir,
            'nilai_huruf' => $nilai->nilai_huruf,
        ], $actor);

        return $nilai;
    }

    /**
     * Rilis seluruh nilai pada satu jadwal kuliah dan hitung ulang KHS mahasiswa.
     */
    public function releaseJadwal(Jadwal $jadwal, User $actor): int
    {
        $nilaiList = Nilai::query()
            ->whereHas('krsDetail', fn ($query) => $query
                ->where('id_jdwl', $jadwal->id_jdwl)
                ->whereHas('krs', fn ($krs) => $krs->where('status_acc', StatusAccKrs::Disetujui)))
            ->where('is_released', false)
            ->whereNotNull('nilai_huruf')
            ->get();

        $jumlah = 0;
        $krsDiproses = [];

        DB::transaction(function () use ($nilaiList, $actor, &$jumlah, &$krsDiproses): void {
            foreach ($nilaiList as $nilai) {
                $nilai->update([
                    'is_released' => true,
                    'released_at' => now(),
                    'released_by' => $actor->id_user,
                ]);
                $jumlah++;

                $nilai->loadMissing('krsDetail.krs.mahasiswa');
                $krs = $nilai->krsDetail?->krs;
                if ($krs) {
                    $krsDiproses[$krs->kode_krs] = $krs;
                }
            }

            foreach ($krsDiproses as $krs) {
                $this->grade->hitungKhs($krs->mahasiswa, $krs);
            }
        });

        if ($jumlah > 0) {
            $this->audit->log('nilai_jadwal_dirilis', $jadwal, ['jumlah' => $jumlah], $actor);
        }

        return $jumlah;
    }

    private function angka(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) $value;
    }
}
