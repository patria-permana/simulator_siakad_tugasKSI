<?php

namespace App\Enums;

enum StatusAkun: string
{
    case Aktif = 'aktif';
    case Lulus = 'lulus';
    case Nonaktif = 'nonaktif';
    case Suspended = 'suspended';
}
