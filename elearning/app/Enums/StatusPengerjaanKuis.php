<?php

namespace App\Enums;

enum StatusPengerjaanKuis: string
{
    case SedangDikerjakan = 'Sedang Dikerjakan';
    case Selesai = 'Selesai';
    case Dinilai = 'Dinilai';
}
