<?php

namespace App\Enums;

enum JenisKegiatanKalender: string
{
    case Krs = 'KRS';
    case Perkuliahan = 'Perkuliahan';
    case Uts = 'UTS';
    case Uas = 'UAS';
    case InputNilai = 'Input_Nilai';
    case Yudisium = 'Yudisium';
    case Lainnya = 'Lainnya';

    public function label(): string
    {
        return match ($this) {
            self::InputNilai => 'Input Nilai',
            default => $this->value,
        };
    }
}
