<?php

namespace App\Enums;

enum JenisMutasi: string
{
    case MASUK = 'MASUK';
    case KELUAR = 'KELUAR';
    case PENYESUAIAN = 'PENYESUAIAN';
    case RETUR = 'RETUR';
}
