<?php

namespace App\Enums;

enum AngsuranStatus: string
{
    case UNPAID = 'UNPAID';
    case PAID = 'PAID';
    case OVERDUE = 'OVERDUE';
}
