<?php

namespace App\Enums;

enum SimpananStatus: string
{
    case PENDING = 'PENDING';
    case POSTED = 'POSTED';
    case REJECTED = 'REJECTED';
}
