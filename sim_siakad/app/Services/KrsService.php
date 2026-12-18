<?php

namespace App\Services;

use App\Enums\JenisKegiatanKalender;
use App\Enums\StatusAccKrs;
use App\Enums\StatusAmbil;
use App\Models\Jadwal;
use App\Models\KalenderAkademik;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\Mahasiswa;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KrsService
{
    public function __construct(private AuditService $audit) {}

    public function buat(User $actor, Mahasiswa $mahasiswa, Semester $semester): Krs
    {
        if (! KalenderAkademik::sedangBerlangsung($semester->id_semester, JenisKegiatanKalender::Krs)) {
            throw ValidationException::withMessages(['krs' => 'Di luar masa pengisian KRS.']);
        }

        if ($mahasiswa->status_mhs->value !== 'Aktif') {
            throw ValidationException::withMessages(['krs' => 'Hanya mahasiswa berstatus Aktif yang dapat mengisi KRS.']);
        }

        if (Krs::where('nim', $mahasiswa->nim)->where('id_semester', $semester->id_semester)->exists()) {
            throw ValidationException::withMessages(['krs' => 'KRS semester ini sudah ada.']);
        }

        $mahasiswa->loadMissing('prodi.kaprodi');
        $kodeKrs = 'KRS-'.$semester->id_semester.'-'.$mahasiswa->nim;

        $krs = Krs::create([
            'kode_krs' => $kodeKrs,
            'nim' => $mahasiswa->nim,
            'id_semester' => $semester->id_semester,
            'tanggal_pengisian' => now()->toDateString(),
            'status_acc' => StatusAccKrs::Draft,
            'nidn_pa' => $mahasiswa->prodi?->nidn_kaprodi,
        ]);

        $this->audit->log('krs_dibuat', $krs, ['nim' => $mahasiswa->nim, 'id_semester' => $semester->id_semester], $actor);

        return $krs;
    }

    public function tambahDetail(User $actor, Krs $krs, Jadwal $jadwal): KrsDetail
    {
        if ($krs->status_acc !== StatusAccKrs::Draft) {
            throw ValidationException::withMessages(['krs' => 'KRS hanya dapat diubah saat berstatus Draft.']);
        }

        if ((int) $jadwal->id_semester !== (int) $krs->id_semester) {
            throw ValidationException::withMessages(['jadwal' => 'Jadwal tidak berasal dari semester KRS ini.']);
        }

        $krs->loadMissing('mahasiswa');
        $jadwal->loadMissing('mataKuliah');

        if ((int) $jadwal->mataKuliah?->id_prodi !== (int) $krs->mahasiswa->id_prodi) {
            throw ValidationException::withMessages(['jadwal' => 'Mata kuliah tidak berasal dari program studi mahasiswa.']);
        }

        $sudahAda = KrsDetail::query()
            ->where('kode_krs', $krs->kode_krs)
            ->whereHas('jadwal', fn ($query) => $query->where('kode_mk', $jadwal->kode_mk))
            ->exists();

        if ($sudahAda) {
            throw ValidationException::withMessages(['jadwal' => 'Mata kuliah ini sudah ada di KRS.']);
        }

        $pernahDiambil = KrsDetail::query()
            ->where('kode_krs', '!=', $krs->kode_krs)
            ->whereHas('krs', fn ($query) => $query->where('nim', $krs->nim))
            ->whereHas('jadwal', fn ($query) => $query->where('kode_mk', $jadwal->kode_mk))
            ->exists();

        $detail = KrsDetail::create([
            'kode_krs' => $krs->kode_krs,
            'id_jdwl' => $jadwal->id_jdwl,
            'status_ambil' => $pernahDiambil ? StatusAmbil::Mengulang : StatusAmbil::Baru,
        ]);

        $this->audit->log('krs_detail_ditambah', $detail, [
            'kode_krs' => $krs->kode_krs,
            'id_jdwl' => $jadwal->id_jdwl,
            'status_ambil' => $detail->status_ambil->value,
        ], $actor);

        return $detail;
    }

    public function hapusDetail(User $actor, KrsDetail $detail): void
    {
        $detail->loadMissing('krs');

        if ($detail->krs->status_acc !== StatusAccKrs::Draft) {
            throw ValidationException::withMessages(['krs' => 'KRS hanya dapat diubah saat berstatus Draft.']);
        }

        $data = ['kode_krs' => $detail->kode_krs, 'id_jdwl' => $detail->id_jdwl];
        $detail->delete();

        $this->audit->log('krs_detail_dihapus', null, $data, $actor);
    }

    public function ajukan(User $actor, Krs $krs): void
    {
        if ($krs->status_acc !== StatusAccKrs::Draft) {
            throw ValidationException::withMessages(['krs' => 'Hanya KRS berstatus Draft yang dapat diajukan.']);
        }

        if (! $krs->detail()->exists()) {
            throw ValidationException::withMessages(['krs' => 'Tambahkan minimal satu mata kuliah sebelum mengajukan KRS.']);
        }

        $krs->update(['status_acc' => StatusAccKrs::Diajukan]);
        $this->audit->log('krs_diajukan', $krs, [], $actor);
    }

    public function revisi(User $actor, Krs $krs): void
    {
        if ($krs->status_acc !== StatusAccKrs::Ditolak) {
            throw ValidationException::withMessages(['krs' => 'Hanya KRS yang ditolak yang dapat direvisi.']);
        }

        $krs->update(['status_acc' => StatusAccKrs::Draft]);
        $this->audit->log('krs_direvisi', $krs, [], $actor);
    }

    public function setujui(User $actor, Krs $krs): void
    {
        DB::transaction(function () use ($actor, $krs): void {
            if ($krs->status_acc !== StatusAccKrs::Diajukan) {
                throw ValidationException::withMessages(['krs' => 'Hanya KRS berstatus Diajukan yang dapat disetujui.']);
            }

            $krs->update(['status_acc' => StatusAccKrs::Disetujui]);
            $this->audit->log('krs_disetujui', $krs, [], $actor);
        });
    }

    public function tolak(User $actor, Krs $krs): void
    {
        if ($krs->status_acc !== StatusAccKrs::Diajukan) {
            throw ValidationException::withMessages(['krs' => 'Hanya KRS berstatus Diajukan yang dapat ditolak.']);
        }

        $krs->update(['status_acc' => StatusAccKrs::Ditolak]);
        $this->audit->log('krs_ditolak', $krs, [], $actor);
    }
}
