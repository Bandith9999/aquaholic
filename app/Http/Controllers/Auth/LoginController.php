<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('auth/login', [
            'as' => in_array($request->query('as'), ['admin', 'coach'], true) ? $request->query('as') : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'role' => ['required', 'in:admin,coach'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'These details do not match our records.']);
        }

        // The account must match the tab the person chose (Admin or Coach).
        if (Auth::user()->role !== $request->input('role')) {
            $actual = Auth::user()->role;
            Auth::guard('web')->logout();

            throw ValidationException::withMessages([
                'email' => 'This is '.($actual === 'admin' ? 'an admin' : 'a coach').' account. Choose "'.ucfirst($actual).'" above to log in.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
