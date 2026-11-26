<?php

namespace App\Enums;

enum ImmobilizeStatus: string
{
    case None = 'none';
    case Pending = 'pending';
    case Locked = 'locked';
}
