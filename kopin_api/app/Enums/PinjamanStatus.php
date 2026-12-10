<?php

namespace App\Enums;

enum PinjamanStatus: string
{
    case ACTIVE = 'ACTIVE';
    case OVERDUE = 'OVERDUE';
    case PAID_OFF = 'PAID_OFF';
}
