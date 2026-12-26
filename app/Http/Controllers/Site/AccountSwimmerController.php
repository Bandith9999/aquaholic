<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Swimmer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** A signed-in user's own swimmers: themselves, their children or both. */
class AccountSwimmerController extends Controller
{
    private const MAX = 20;

    public function index(): Response|RedirectResponse
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer) {
            return redirect()->route('sign-in');
        }

        return Inertia::render('account-swimmers', [
            'swimmers' => $customer->swimmers()->orderByDesc('is_owner')->orderBy('name')->get()->map->toFormArray(),
            'levels' => Swimmer::LEVELS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = $this->customer();
        $data = $request->validate(Swimmer::rules($customer));
        if ($customer->swimmers()->count() >= self::MAX) {
            throw ValidationException::withMessages(['name' => 'You have added the most swimmers possible.']);
        }
        $customer->swimmers()->create($data);

        return back();
    }

    public function update(Request $request, int $swimmer): RedirectResponse
    {
        $customer = $this->customer();
        $found = $customer->swimmers()->findOrFail($swimmer);
        $found->update($request->validate(Swimmer::rules($customer, $found)));

        return back();
    }

    public function destroy(int $swimmer): RedirectResponse
    {
        $this->customer()->swimmers()->findOrFail($swimmer)->delete();

        return back();
    }

    private function customer(): Customer
    {
        return Auth::guard('customer')->user() ?? abort(403);
    }
}
