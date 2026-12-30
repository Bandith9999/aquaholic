<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Coach;
use App\Models\CoachPayment;
use App\Models\CoachRate;
use App\Support\CoachPay;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** What coaches earn and are paid. Admins set the rates and pay; a coach sees only their own page. */
class CoachPayController extends Controller
{
    public function index(): Response
    {
        $coaches = Coach::with('rates')->orderBy('sort_order')->orderBy('id')->get();
        $totals = CoachPay::totals($coaches->modelKeys());

        return Inertia::render('dashboard/pay', [
            'coaches' => $coaches->map(fn (Coach $c) => [...$this->coachData($c), ...$totals[$c->id]]),
            'today' => now(Booking::TIMEZONE)->toDateString(),
        ]);
    }

    public function show(Coach $coach): Response
    {
        Gate::authorize('viewPay', $coach);
        $today = now(Booking::TIMEZONE);
        $done = $coach->bookings()->where('status', 'done');
        $lessons = (clone $done)->with(['lessonType', 'swimmer'])->orderByDesc('date')->orderByDesc('start_time')->orderBy('id')->paginate(20);

        return Inertia::render('dashboard/coach-pay', [
            'coach' => [...$this->coachData($coach), ...CoachPay::totals([$coach->id])[$coach->id]],
            'earnedThisMonth' => round((float) (clone $done)->whereDate('date', '>=', $today->copy()->startOfMonth()->toDateString())
                ->whereDate('date', '<=', $today->copy()->endOfMonth()->toDateString())->sum(DB::raw('coalesce(coach_pay, 0) + coalesce(transport_fee, 0)')), 2),
            'today' => $today->toDateString(),
            'rateHistory' => $coach->rates->reverse()->values()->map(fn (CoachRate $rate) => [
                'from' => $rate->starts_on->format('Y-m-d'),
                'rates' => collect($rate->amounts)->map(fn ($amount, $minutes) => ['minutes' => (int) $minutes, 'amount' => $amount])->values(),
            ]),
            'lessons' => $lessons->through(fn (Booking $b) => [
                'id' => $b->id, 'date' => $b->date->format('Y-m-d'), 'start' => substr($b->start_time, 0, 5), 'length' => $b->length,
                'lesson' => trim($b->lessonType?->name.' '.$b->lessonType?->ratio), 'swimmer' => $b->swimmerName(),
                'pay' => $b->coach_pay === null ? null : (float) $b->coach_pay, 'transport' => $b->transport_fee,
            ]),
            'payments' => $coach->payments()->with('paidBy')->get()->map(fn (CoachPayment $p) => [
                'id' => $p->id, 'amount' => (float) $p->amount, 'date' => $p->paid_on->format('Y-m-d'), 'reference' => $p->reference,
                'receipt' => $p->receipt ? route('dashboard.pay.receipt', [$coach, $p], false) : null,
                'paidBy' => $p->paidBy?->name, 'isCancelled' => $p->cancelled_at !== null,
            ]),
        ]);
    }

    public function updateRate(Request $request, Coach $coach): RedirectResponse
    {
        $data = $request->validate([
            'rates' => ['required', 'array:'.implode(',', CoachPay::lengths($coach))],
            'rates.*' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:10000'],
        ], attributes: ['rates.*' => 'amount']);
        $amounts = array_map(floatval(...), array_filter($data['rates'], fn ($rate) => $rate !== null));
        DB::transaction(function () use ($coach, $amounts) {
            if ($amounts != ($coach->rates->last()?->amounts ?? [])) {
                $today = now(Booking::TIMEZONE)->toDateString();
                $rate = $coach->rates()->whereDate('starts_on', $today)->first() ?? $coach->rates()->make(['starts_on' => $today]);
                $rate->fill(['amounts' => $amounts])->save();
            }
            CoachPay::fillMissing($coach);
        });

        return back()->with('success', 'Rates saved for '.$coach->name.'.');
    }

    /** Pay all or part of the balance. The coach is locked, so clicking twice can't pay twice. */
    public function store(Request $request, Coach $coach): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now(Booking::TIMEZONE)->toDateString()],
            'reference' => ['nullable', 'string', 'max:190'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.config('aquaholic.uploads.max_kb')],
        ], ['paid_on.before_or_equal' => 'The date can\'t be in the future.']);

        $payment = DB::transaction(function () use ($request, $coach, $data) {
            Coach::whereKey($coach->id)->lockForUpdate()->first();
            $balance = CoachPay::balance($coach);
            if ((float) $data['amount'] > $balance) {
                throw ValidationException::withMessages(['amount' => $balance > 0 ? 'The balance is $'.number_format($balance, 2).'.' : 'There is nothing to pay now.']);
            }

            return $coach->payments()->create([
                'amount' => $data['amount'], 'paid_on' => $data['paid_on'], 'reference' => $data['reference'] ?? null,
                'receipt' => $request->hasFile('receipt') ? basename($request->file('receipt')->store(CoachPayment::RECEIPTS, 'local')) : null,
                'paid_by_id' => $request->user()->id,
            ]);
        });
        Notify::coachPaid($payment, $request->user());

        return back()->with('success', $coach->name.' was paid $'.number_format((float) $payment->amount, 2).'.');
    }

    /** For a mistake: the amount goes back to the balance and the payment stays in the list as cancelled. */
    public function cancel(Request $request, Coach $coach, CoachPayment $payment): RedirectResponse
    {
        abort_unless($payment->coach_id === $coach->id, 404);
        if ($payment->cancelled_at === null) {
            $payment->update(['cancelled_at' => now()]);
            Notify::coachPaid($payment, $request->user());
        }

        return back()->with('success', 'Payment cancelled. The amount is back in the balance.');
    }

    public function receipt(Coach $coach, CoachPayment $payment): StreamedResponse
    {
        Gate::authorize('viewPay', $coach);
        $path = CoachPayment::RECEIPTS.'/'.$payment->receipt;
        abort_unless($payment->coach_id === $coach->id && $payment->receipt && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** @return array<string, mixed> */
    private function coachData(Coach $coach): array
    {
        return ['slug' => $coach->slug, 'name' => $coach->name, 'role' => $coach->role, 'photo' => $coach->photo, 'face' => $coach->face,
            'rates' => array_map(fn (int $minutes) => ['minutes' => $minutes, 'amount' => $coach->rates->last()?->amounts[$minutes] ?? null], CoachPay::lengths($coach))];
    }
}
