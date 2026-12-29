<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\PaymentCheck;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A signed-in parent sends the receipt for a lesson they booked, and sees it again when it is paid. */
class BookingPaymentController extends Controller
{
    public function store(Request $request, string $ref): JsonResponse
    {
        $booking = Auth::guard('customer')->user()->bookings()->where('ref', $ref)->firstOrFail();
        $request->validate(['receipt' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('aquaholic.uploads.max_kb'), 'dimensions:min_width=200,min_height=200,max_width=8000,max_height=8000']], [
            'receipt.max' => $tooLarge = 'This picture is too large. Please send one under 8 MB.',
            'receipt.uploaded' => $tooLarge,
            'receipt.*' => 'Please send a clear picture of the receipt (JPG or PNG).',
        ]);

        $payment = PaymentCheck::submit($booking, $request->file('receipt'));

        return response()->json([
            'status' => $payment->status, 'reason' => $payment->status === 'rejected' ? $payment->reason : null,
            'isConfirmed' => $payment->booking()->value('status') === 'confirmed',
        ]);
    }

    public function show(string $ref): StreamedResponse
    {
        $booking = Auth::guard('customer')->user()->bookings()->where('ref', $ref)->firstOrFail();

        return $booking->payments()->where('status', 'approved')->firstOrFail()->receiptResponse();
    }
}
