<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Draft     = 'draft';
    case Submitted = 'submitted';
    case Approved  = 'approved';
    case Preparing = 'preparing';
    case Shipped   = 'shipped';
    case Cancelled = 'cancelled';
}
