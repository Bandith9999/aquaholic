<?php

namespace App\Models;

use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A parent's payment for a lesson: a receipt they sent, or an admin's mark that it is paid. See App\Support\PaymentCheck. */
#[Fillable(['booking_id', 'amount', 'status', 'receipt', 'receipt_hash', 'reading', 'transaction_number', 'reason', 'reviewed_by_id'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /** Folder on the private disk. */
    public const RECEIPTS = 'payment-receipts';

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'reading' => 'array'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_id');
    }

    /** When it was paid, in the club's time: as on the receipt, or else when it was added. */
    public function paidAt(): string
    {
        return $this->reading['paid_at'] ?? $this->created_at->timezone(Booking::TIMEZONE)->format('Y-m-d H:i');
    }

    /** The picture of the receipt, never kept by the browser. Check first who may see it. */
    public function receiptResponse(): StreamedResponse
    {
        $path = self::RECEIPTS.'/'.$this->receipt;
        abort_unless($this->receipt && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    /**
     * For the parent, when their payment is approved.
     *
     * @return array{amount: float, paidAt: string, number: string|null, image: string|null}|null
     */
    public function toReceipt(): ?array
    {
        return $this->status !== 'approved' ? null : ['amount' => (float) $this->amount, 'paidAt' => $this->paidAt(), 'number' => $this->transaction_number,
            'image' => $this->receipt ? route('bookings.receipt.show', $this->booking->ref, false) : null];
    }

    /** @return array<string, mixed> for admins */
    public function toDashboardArray(): array
    {
        return [
            'status' => $this->status, 'amount' => (float) $this->amount, 'number' => $this->transaction_number, 'reason' => $this->reason,
            'paidAt' => $this->reading['paid_at'] ?? null, 'at' => $this->created_at->toIso8601String(),
            'receipt' => $this->receipt ? route('dashboard.payments.receipt', $this, false) : null,
            'checkedBy' => $this->reviewedBy?->name ?? ($this->status === 'approved' ? 'AI' : null),
        ];
    }
}
