<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Support\TelegramBot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/** Staff change their own password. Their other devices are signed out by the auth.session middleware. */
class PasswordController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::defaults()],
        ], [
            'current_password.current_password' => 'This is not your current password.',
            'password.confirmed' => 'The two new passwords do not match.',
            'password.different' => 'Choose a password that is different from the current one.',
        ]);
        $request->user()->update(['password' => $data['password']]);
        TelegramBot::warn($request->user(), 'Password changed');

        return back()->with('success', 'Password changed.');
    }
}
