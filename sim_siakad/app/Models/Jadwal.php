<?php

namespace App\Models;

use App\Enums\Hari;
use App\Enums\JenisJadwal;
use App\Enums\StatusAccKrs;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('jadwal')]
#[Fillable(['kode_mk', 'nidn', 'kode_kls', 'id_semester', 'id_ruang', 'hari', 'jam_mulai', 'jam_selesai', 'jenis', 'materi_ringkas'])]
#[WithoutTimestamps]
class Jadwal extends Model
{
    protected $primaryKey = 'id_jdwl';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hari' => Hari::class,
            'jenis' => JenisJadwal::class,
        ];
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'kode_mk', 'kode_mk');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'nidn', 'nidn');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kode_kls', 'kode_kls');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'id_semester', 'id_semester');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'id_ruang', 'id_ruang');
    }

    public function krsDetail(): HasMany
    {
        return $this->hasMany(KrsDetail::class, 'id_jdwl', 'id_jdwl');
    }

    public function materi(): HasMany
    {
        return $this->hasMany(MateriSesi::class, 'id_jdwl', 'id_jdwl');
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(Tugas::class, 'id_jdwl', 'id_jdwl');
    }

    public function ujianCbt(): HasMany
    {
        return $this->hasMany(UjianCbt::class, 'id_jdwl', 'id_jdwl');
    }

    public function isDiampuOleh(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $dosen = $user->relationLoaded('dosen') ? $user->dosen : $user->dosen()->first();

        return $dosen !== null && $this->nidn === $dosen->nidn;
    }

    public function terdaftarUntuk(Mahasiswa $mahasiswa): bool
    {
        return $this->krsDetail()
            ->where('id_jdwl', $this->id_jdwl)
            ->whereHas('krs', fn ($query) => $query
                ->where('nim', $mahasiswa->nim)
                ->where('status_acc', StatusAccKrs::Disetujui))
            ->exists();
    }

    /**
     * @return Collection<int, Mahasiswa>
     */
    public function mahasiswaTerdaftar(): Collection
    {
        return Mahasiswa::query()
            ->whereHas('krs', fn ($query) => $query
                ->where('status_acc', StatusAccKrs::Disetujui)
                ->whereHas('detail', fn ($detail) => $detail->where('id_jdwl', $this->id_jdwl)))
            ->orderBy('nim')
            ->get();
    }
}
