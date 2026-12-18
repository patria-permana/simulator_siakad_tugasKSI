<?php

namespace App\Models;

use App\Enums\JenisKegiatanKalender;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('kalender_akademik')]
#[Fillable(['id_semester', 'nama_kegiatan', 'tanggal_mulai', 'tanggal_selesai', 'jenis_kegiatan'])]
#[WithoutTimestamps]
class KalenderAkademik extends Model
{
    protected $primaryKey = 'id_kalender';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'datetime',
            'tanggal_selesai' => 'datetime',
            'jenis_kegiatan' => JenisKegiatanKalender::class,
        ];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'id_semester', 'id_semester');
    }

    public static function sedangBerlangsung(int $idSemester, JenisKegiatanKalender $jenis): bool
    {
        $now = now();

        return static::query()
            ->where('id_semester', $idSemester)
            ->where('jenis_kegiatan', $jenis)
            ->where('tanggal_mulai', '<=', $now)
            ->where('tanggal_selesai', '>=', $now)
            ->exists();
    }

    public static function jendelaAktif(int $idSemester, JenisKegiatanKalender $jenis): ?self
    {
        $now = now();

        return static::query()
            ->where('id_semester', $idSemester)
            ->where('jenis_kegiatan', $jenis)
            ->where('tanggal_mulai', '<=', $now)
            ->where('tanggal_selesai', '>=', $now)
            ->orderByDesc('tanggal_mulai')
            ->first();
    }
}
