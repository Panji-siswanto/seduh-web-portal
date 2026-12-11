<?php

namespace App\Enums;

enum ContactTopic: string
{
    case Product = 'product';
    case Pickup = 'pickup';
    case Partnership = 'partnership';
    case Other = 'other';
}