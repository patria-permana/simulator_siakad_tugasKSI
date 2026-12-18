<?php

namespace App\Enums;

enum StatusMahasiswa: string
{
    case Aktif = 'Aktif';
    case Cuti = 'Cuti';
    case Lulus = 'Lulus';
    case Nonaktif = 'Nonaktif';
}
