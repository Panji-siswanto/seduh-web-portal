<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'order_id',
        'from_status',
        'to_status',
        'changed_by',
        'note',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => OrderStatus::class,
            'to_status' => OrderStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /**
     * Normalize verbose or legacy technical timeline notes into clean display copy.
     */
    public function displayNote(): ?string
    {
        $note = trim((string) $this->note);

        if ($note === '') {
            return null;
        }

        $exactMap = [
            'Order placed (30-minute stock reservation active).' => 'Order placed.',
            'Automatically expired after 30-minute payment hold.' => 'Payment window expired.',
            'Cancelled by customer prior to payment.' => 'Cancelled by customer.',
            'Pickup verified and handed over via QR/code lookup.' => 'Pickup verified and completed.',
        ];

        if (isset($exactMap[$note])) {
            return $exactMap[$note];
        }

        if (preg_match('/^Payment confirmed via Midtrans \(([^·)]+)(?:\s*·[^)]+)?\)\.?$/i', $note, $m)) {
            return 'Payment confirmed via '.trim($m[1]).'.';
        }

        if (preg_match('/^Midtrans payment expired \([^)]+\) and reserved stock was released\.?$/i', $note)) {
            return 'Payment expired.';
        }

        if (preg_match('/^Late Midtrans settlement received \([^)]+\) after order was ([^—]+)—\s*manual staff review required\.?$/i', $note, $m)) {
            return 'Late payment received after order was '.trim($m[1]).' — review required.';
        }

        if (preg_match('/^Dispatched via (.+?) \(Resi:\s*([^)]+)\)\.?$/i', $note, $m)) {
            return 'Dispatched via '.trim($m[1]).' · Resi '.trim($m[2]);
        }

        if (preg_match('/^Shipment delivered \(Resi:\s*([^)]+)\)\.?$/i', $note, $m)) {
            return trim($m[1]) === '-' ? 'Shipment delivered.' : 'Shipment delivered · Resi '.trim($m[1]);
        }

        return $note;
    }
}