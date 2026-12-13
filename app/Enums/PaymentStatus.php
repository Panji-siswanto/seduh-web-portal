<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Settlement = 'settlement';
    case Capture = 'capture';
    case Deny = 'deny';
    case Cancel = 'cancel';
    case Expire = 'expire';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Settlement => 'Settled',
            self::Capture => 'Captured',
            self::Deny => 'Denied',
            self::Cancel => 'Cancelled',
            self::Expire => 'Expired',
            self::Refund => 'Refunded',
        };
    }

    public function isPaid(?string $fraudStatus = null): bool
    {
        if ($this === self::Settlement) {
            return true;
        }

        if ($this === self::Capture) {
            return $fraudStatus === null || $fraudStatus === '' || $fraudStatus === 'accept';
        }

        return false;
    }

    public function isTerminalFailure(): bool
    {
        return in_array($this, [self::Deny, self::Cancel, self::Expire, self::Refund], true);
    }
}
