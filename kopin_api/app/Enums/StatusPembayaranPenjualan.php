<?php

namespace App\Enums;

enum StatusPembayaranPenjualan: string
{
    case UNPAID = 'UNPAID';
    case PENDING_VERIFICATION = 'PENDING_VERIFICATION';
    case PAID = 'PAID';
}
