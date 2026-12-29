<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coach;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin: the staff (parents' accounts are in CustomerController). A coach's account and website profile are made together;
 * for an admin the profile is optional. Coaches without an account are listed too, so that one can be added.
 */
class UserController extends Controller
{
    /** Sent instead of a coach's slug to make a new profile for an admin. */
    private const string NEW_PROFILE = '+new';

    public function index(): Response
    {
        $users = User::with(['coach' => fn ($coach) => $coach->withCount('availabilities')])->orderBy('role')->orderBy('name')->get();
        $withoutAccount = Coach::doesntHave('user')->withCount('availabilities')->orderBy('sort_order')->orderBy('id')->get();

        return Inertia::render('dashboard/users', [
            'users' => $users->map(fn (User $user) => $this->toRow($user, $user->coach))
                ->concat($withoutAccount->map(fn (Coach $coach) => $this->toRow(null, $coach)))->values(),
        ]);
    }

    /** @return array<string, mixed> */
    private function toRow(?User $user, ?Coach $coach): array
    {
        return [
            'id' => $user?->id, 'name' => $user->name ?? $coach->name, 'username' => $user?->username, 'role' => $user->role ?? 'coach', 'isDisabled' => $user?->disabled_at !== null,
            'hasTelegramBot' => $user?->telegram_chat_id !== null, 'telegramName' => $user?->telegram_username,
            'coach' => $coach ? [
                'slug' => $coach->slug, 'name' => $coach->name, 'title' => $coach->role, 'photo' => $coach->photo,
                'hours' => $coach->availabilities_count, 'isActive' => $coach->is_active,
            ] : null,
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->save(new User, $this->validated($request));

        return $user->coach?->wasRecentlyCreated
            ? redirect()->route('dashboard.coaches.profile', $user->coach)->with('success', 'Account created. Fill in their profile.')
            : back()->with('success', 'Account created.');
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
        $this->save($user, $data);

        return back()->with('success', 'Account saved.');
    }

    /** Saves the account with its coach profile. A profile with the same name as the account is renamed with it. */
    private function save(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data) {
            $oldName = $user->name;
            $coach = $data['coach'] === self::NEW_PROFILE ? Coach::createNamed($data['name']) : Coach::firstWhere('slug', $data['coach']);
            if ($coach && $coach->name === $oldName) {
                $coach->update(['name' => $data['name']]);
            }
            $user->fill(Arr::except($data, 'coach'))->coach()->associate($coach);
            $user->save();

            return $user;
        });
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
            'name' => ['required', 'string', 'max:80'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::defaults()],
            'role' => ['required', Rule::in(['admin', 'coach'])],
            'coach' => ['nullable', 'string'],
        ]);
        $data['coach'] ??= null;
        if ($data['role'] === 'coach') {
            $data['coach'] ??= $user?->coach?->slug ?? self::NEW_PROFILE;
        }
        $isSomeoneElse = fn (Builder $account) => $account->whereKeyNot($user?->id ?? 0);
        if ($data['coach'] === self::NEW_PROFILE) {
            if (Coach::where('name', $data['name'])->doesntHave('user')->exists()) {
                throw ValidationException::withMessages(['name' => $data['name'].' is already in the list. Use "Create login" there, or choose another name.']);
            }
        } elseif ($data['coach'] !== null && ! Coach::where('slug', $data['coach'])->whereDoesntHave('user', $isSomeoneElse)->exists()) {
            throw ValidationException::withMessages(['coach' => 'This coach already has an account, or was removed.']);
        }

        return $data;
    }
}
