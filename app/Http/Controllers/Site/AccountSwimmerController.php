<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Swimmer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/** A signed-in user sees their swimmers and progress. Only admins and coaches change them (Dashboard\SwimmerController). */
class AccountSwimmerController extends Controller
{
    public function __invoke(): Response|RedirectResponse
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer) {
            return redirect()->route('sign-in');
        }

        return Inertia::render('account-swimmers', [
            'swimmers' => $customer->swimmers()->orderByDesc('is_owner')->orderBy('name')->get()
                ->map(fn (Swimmer $s) => Arr::except($s->toFormArray(), 'notes')), // notes are for staff
        ]);
    }
}
