<?php

namespace App\Enums;

enum MembershipStatus: string
{
    case PENDING = 'PENDING';
    case ACTIVE = 'ACTIVE';
    case REJECTED = 'REJECTED';
    case INACTIVE = 'INACTIVE';
}
