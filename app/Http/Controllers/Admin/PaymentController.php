<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Support\PaymentCheck;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** What an admin does with the payment of a lesson: approve or send back a receipt, or mark it as paid without one. */
class PaymentController extends Controller
{
    public function approve(Request $request, Booking $booking): RedirectResponse
    {
        $payment = DB::transaction(function () use ($booking) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'unpaid') {
                throw ValidationException::withMessages(['status' => 'This lesson is not waiting for a payment.']);
            }

            return $locked->payments()->where('status', 'review')->first() ?? $locked->payments()->create(['amount' => $locked->price, 'status' => 'review']);
        });
        PaymentCheck::approve($payment, $request->user());

        return back()->with('success', $booking->refresh()->status === 'pending'
            ? 'Payment approved. The coach is busy at this time, so choose another coach.' : 'Payment approved. Booking '.$booking->ref.' is confirmed.');
    }

    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:300']], ['reason.required' => 'Add a reason.']);
        $payment = $booking->payments()->where('status', 'review')->first();
        if (! $payment) {
            throw ValidationException::withMessages(['reason' => 'There is no receipt to check.']);
        }
        PaymentCheck::reject($payment, $request->user(), $data['reason']);

        return back()->with('success', 'Receipt sent back. The parent can send another one.');
    }

    public function receipt(Payment $payment): StreamedResponse
    {
        $path = Payment::RECEIPTS.'/'.$payment->receipt;
        abort_unless($payment->receipt && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
