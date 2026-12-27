<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coach;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** Admin: staff accounts (swimmers' accounts are in CustomerController). A coach account is linked to one coach profile; for an admin the link is optional. */
class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('dashboard/users', [
            'users' => User::with('coach')->orderBy('role')->orderBy('name')->get()->map(fn (User $u) => [
                'id' => $u->id, 'name' => $u->name, 'username' => $u->username, 'role' => $u->role,
                'coach' => $u->coach?->slug, 'coachName' => $u->coach?->name, 'isDisabled' => $u->disabled_at !== null,
            ]),
            'coaches' => Coach::orderBy('name')->get(['slug', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        User::create($data);

        return back()->with('success', 'Account created.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        if ($user->is($request->user()) && $data['role'] !== 'admin') {
            return back()->withErrors(['role' => 'You cannot remove your own admin role.']);
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);

        return back()->with('success', 'Account saved.');
    }

    /** Disable or enable an account. A disabled one is signed out at once; its lessons and notes are kept. */
    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $isDisabled = $request->validate(['disabled' => ['required', 'boolean']])['disabled'];
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'You cannot disable your own account.']);
        }
        $user->update(['disabled_at' => $isDisabled ? ($user->disabled_at ?? now()) : null]);

        return back()->with('success', $user->name.($isDisabled ? ' is disabled and can no longer log in.' : ' can log in again.'));
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::min(8)],
            'role' => ['required', Rule::in(['admin', 'coach'])],
            'coach' => ['nullable', 'required_if:role,coach', Rule::exists('coaches', 'slug')],
        ]);
        $data['coach_id'] = empty($data['coach']) ? null : Coach::where('slug', $data['coach'])->value('id');
        unset($data['coach']);

        return $data;
    }
}
