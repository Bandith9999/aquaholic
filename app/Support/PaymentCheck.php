<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Payments of parents. A receipt waits as "review" until it is decided: the AI reads it (ReceiptReader) and the rules here
 * approve it, send it back, or leave it for an admin when there is doubt. Only an approved payment takes the coach's time.
 */
class PaymentCheck
{
    /** After this many receipts that were sent back, an admin looks at the next one. */
    private const TRIES = 3;

    /** Receipts the AI reads for one parent in a day; an admin looks at the others. */
    private const READS_A_DAY = 15;

    /** And for all parents together, so many new accounts can't run up the bill. */
    private const CLUB_READS_A_DAY = 200;

    /** Clocks of phones and banks differ a little. */
    private const CLOCK_MINUTES = 10;

    /** A parent sends a receipt. The result is approved, rejected or left in review. */
    public static function submit(Booking $booking, UploadedFile $file): Payment
    {
        $image = $file->getContent();
        $hash = hash('sha256', $image);

        $payment = DB::transaction(function () use ($booking, $file, $hash) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $problem = match (true) {
                $locked->status === 'cancelled' => 'This lesson was cancelled.',
                $locked->status !== 'unpaid' => 'This lesson is already paid.',
                $locked->payments()->where('status', 'review')->exists() => 'We are already checking your payment.',
                Payment::where('receipt_hash', $hash)->exists() => 'This receipt was already used. Please send the receipt of this payment.',
                default => null,
            };
            if ($problem) {
                throw ValidationException::withMessages(['receipt' => $problem]);
            }

            return $locked->payments()->create([
                'amount' => $locked->price, 'receipt' => basename($file->store(Payment::RECEIPTS, 'local')), 'receipt_hash' => $hash, 'reason' => 'Not checked by the AI.',
            ]);
        });

        $isTooMany = $booking->payments()->where('status', 'rejected')->count() >= self::TRIES
            || Payment::whereRelation('booking', 'customer_id', $booking->customer_id)->where('created_at', '>', now()->subDay())->count() > self::READS_A_DAY
            || Payment::where('created_at', '>', now()->subDay())->count() > self::CLUB_READS_A_DAY;
        $reading = $isTooMany ? null : ReceiptReader::read($image, $file->getMimeType());
        if (! $isTooMany && ReceiptReader::isReady() && ($reading === null || self::isSuspicious($payment, $reading))) {
            $reading = ReceiptReader::read($image, $file->getMimeType(), isSecondLook: true) ?? $reading;
        }
        if ($reading) {
            self::decide($payment, $reading);
        } elseif ($isTooMany) {
            $payment->update(['reason' => 'Many receipts were sent.']);
        }
        if ($payment->refresh()->status === 'review') {
            Notify::paymentToCheck($payment);
        }

        return $payment;
    }

    /**
     * Whether the stronger model should look again before this is decided. Not when the picture is no payment at all, or
     * when an admin has to decide anyway.
     *
     * @param  array<string, mixed>  $reading
     */
    private static function isSuspicious(Payment $payment, array $reading): bool
    {
        return $reading['is_receipt'] && $reading['is_completed'] && ! $payment->booking->startsAt()->isPast()
            && (self::whySendBack($payment, $reading) ?? self::whyDoubt($payment, $reading, self::numbers($reading))) !== null;
    }

    /** @param  array<string, mixed>  $reading */
    private static function decide(Payment $payment, array $reading): void
    {
        $numbers = self::numbers($reading);
        $payment->update(['reading' => $reading, 'transaction_number' => $numbers[0] ?? null]);

        if ($sendBack = self::whySendBack($payment, $reading)) {
            $payment->update(['status' => 'rejected', 'reason' => $sendBack]);

            return;
        }
        if (! self::claim($payment, $numbers)) {
            $payment->update(['status' => 'rejected', 'reason' => 'This receipt was already used. Please send the receipt of this payment.']);

            return;
        }
        $doubt = self::whyDoubt($payment, $reading, $numbers);
        $payment->update(['reason' => $doubt]);
        if (! $doubt) {
            self::approve($payment);
        }
    }

    /**
     * Something the parent can put right with another receipt; they see this text.
     *
     * @param  array<string, mixed>  $reading
     */
    private static function whySendBack(Payment $payment, array $reading): ?string
    {
        $isUsd = strtoupper((string) $reading['currency']) === 'USD';

        return match (true) {
            ! $reading['is_receipt'] => 'We could not see a payment receipt in this picture. Please send a clear screenshot of the receipt.',
            ! $reading['is_completed'] => 'This payment is not completed yet. Please send the receipt after it is paid.',
            $reading['receiver_name'] !== null && ! self::isClubName($reading['receiver_name']) && self::account($reading) !== PaymentSetting::current()->account => 'This payment was sent to another account.',
            $isUsd && $reading['amount'] !== null && round((float) $reading['amount'], 2) !== round((float) $payment->amount, 2) => 'The amount on this receipt is not the price of this lesson.',
            default => null,
        };
    }

    /**
     * Something only a person should decide; admins see this text.
     *
     * @param  array<string, mixed>  $reading
     * @param  list<string>  $numbers
     */
    private static function whyDoubt(Payment $payment, array $reading, array $numbers): ?string
    {
        $paidAt = self::paidAt($reading['paid_at']);
        $account = self::account($reading);

        return match (true) {
            $reading['editing_signs'] !== [] => mb_substr('The picture may be edited: '.implode(' ', $reading['editing_signs']), 0, 300),
            strtoupper((string) $reading['currency']) !== 'USD' || $reading['amount'] === null => 'The amount in US dollars is not shown.',
            $reading['receiver_name'] === null => 'The name of the receiver is not shown.',
            ! self::isClubName($reading['receiver_name']) => 'The name of the receiver is not the club\'s.',
            strlen($account) === strlen(PaymentSetting::current()->account) && ! str_contains((string) $reading['receiver_account'], '*') && $account !== PaymentSetting::current()->account => 'The account number is not the club\'s.',
            $numbers === [] => 'There is no transaction number.',
            $paidAt === null => 'The date and time are not shown.',
            $paidAt->lt($payment->booking->created_at->subMinutes(self::CLOCK_MINUTES)) => 'It was paid before this lesson was booked.',
            $paidAt->gt(now()->addMinutes(self::CLOCK_MINUTES)) => 'The date on the receipt is in the future.',
            $payment->booking->startsAt()->isPast() => 'The lesson has already started.',
            default => null,
        };
    }

    /**
     * The payment is good: the lesson is confirmed and takes the coach's time. When another lesson took that time
     * meanwhile, the paid lesson waits for an admin to choose another coach.
     */
    public static function approve(Payment $payment, ?User $admin = null): bool
    {
        $isApproved = DB::transaction(function () use ($payment, $admin) {
            $coach = Coach::whereKey($payment->booking->coach_id)->lockForUpdate()->first(); // two parents can't get the same time
            $booking = Booking::whereKey($payment->booking_id)->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'unpaid' || $payment->fresh()->status !== 'review') {
                return false;
            }
            $payment->update(['status' => 'approved', 'reason' => null, 'reviewed_by_id' => $admin?->id]);
            $booking->update(['status' => $booking->isTimeTaken($coach) ? 'pending' : 'confirmed',
                ...($admin ? ['handled_by_id' => $admin->id, 'handled_at' => now()] : [])]);
            $payment->setRelation('booking', $booking);

            return true;
        }, attempts: 3);
        if ($isApproved) {
            Notify::bookingPaid($payment->booking, $payment, $admin);
        }

        return $isApproved;
    }

    /** An admin sends a receipt back; its numbers can be used again. */
    public static function reject(Payment $payment, User $admin, string $reason): void
    {
        DB::transaction(function () use ($payment, $admin, $reason) {
            $payment->update(['status' => 'rejected', 'reason' => $reason, 'reviewed_by_id' => $admin->id]);
            DB::table('payment_numbers')->where('payment_id', $payment->id)->delete();
        });
        TelegramBot::tell($payment->booking, 'Payment not accepted', $reason, 'cancelled');
    }

    /**
     * Keeps the numbers of this receipt for this payment. False when one of them already paid for another lesson.
     *
     * @param  list<string>  $numbers
     */
    private static function claim(Payment $payment, array $numbers): bool
    {
        return DB::transaction(function () use ($payment, $numbers) {
            $added = DB::table('payment_numbers')->insertOrIgnore(array_map(fn (string $number) => ['number' => $number, 'payment_id' => $payment->id], $numbers));
            if ($added === count($numbers)) {
                return true;
            }
            DB::table('payment_numbers')->where('payment_id', $payment->id)->delete();

            return false;
        });
    }

    /**
     * Written the same way every time, so spaces or # make no other number.
     *
     * @param  array<string, mixed>  $reading
     * @return list<string>
     */
    private static function numbers(array $reading): array
    {
        return collect($reading['transaction_numbers'])->map(fn (string $number) => mb_substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($number)), 0, 100))
            ->filter(fn (string $number) => strlen($number) >= 6 && $number !== PaymentSetting::current()->account)->unique()->values()->all();
    }

    /** @param  array<string, mixed>  $reading */
    private static function account(array $reading): string
    {
        return preg_replace('/\D/', '', (string) $reading['receiver_account']);
    }

    private static function isClubName(string $name): bool
    {
        $words = fn (string $text) => preg_split('/[^A-Z]+/', strtoupper($text), flags: PREG_SPLIT_NO_EMPTY);

        return array_diff($words(PaymentSetting::current()->name), $words($name)) === [];
    }

    private static function paidAt(?string $text): ?Carbon
    {
        return $text !== null && Carbon::canBeCreatedFromFormat($text, 'Y-m-d H:i') ? Carbon::createFromFormat('Y-m-d H:i', $text, Booking::TIMEZONE) : null;
    }
}
