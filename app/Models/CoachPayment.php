<?php

namespace App\Models;

use Database\Factories\CoachPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Money an admin paid to a coach. A cancelled payment stays in the list but no longer counts. */
#[Fillable(['coach_id', 'amount', 'paid_on', 'reference', 'receipt', 'paid_by_id', 'cancelled_at'])]
class CoachPayment extends Model
{
    /** @use HasFactory<CoachPaymentFactory> */
    use HasFactory;

    /** Folder on the private disk. */
    public const RECEIPTS = 'coach-payments';

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_on' => 'date:Y-m-d', 'cancelled_at' => 'datetime'];
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by_id');
    }
}
