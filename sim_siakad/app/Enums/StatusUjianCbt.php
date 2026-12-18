<?php

namespace App\Enums;

enum StatusUjianCbt: string
{
    case BelumMulai = 'Belum Mulai';
    case SedangDikerjakan = 'Sedang Dikerjakan';
    case Selesai = 'Selesai';
    case Dinilai = 'Dinilai';
}
