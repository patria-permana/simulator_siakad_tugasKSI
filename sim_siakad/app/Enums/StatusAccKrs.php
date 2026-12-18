<?php

namespace App\Enums;

enum StatusAccKrs: string
{
    case Draft = 'Draft';
    case Diajukan = 'Diajukan';
    case Disetujui = 'Disetujui';
    case Ditolak = 'Ditolak';
}
