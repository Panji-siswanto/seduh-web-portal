<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case Processing = 'processing';
    case ReadyForPickup = 'ready_for_pickup';
    case Shipped = 'shipped';
    case Finished = 'finished';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Pending Payment',
            self::Paid => 'Paid',
            self::Processing => 'Processing',
            self::ReadyForPickup => 'Ready for Pickup',
            self::Shipped => 'Shipped',
            self::Finished => 'Finished',
            self::Cancelled => 'Cancelled',
            self::Expired => 'Expired',
        };
    }
}