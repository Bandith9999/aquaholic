<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coach;
use App\Support\CoachPay;
use App\Support\PublicUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Admin: add or remove coaches. Profiles are edited in CoachProfileController. */
class CoachController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('dashboard/coaches', [
            'coaches' => Coach::withCount('availabilities')->with('user:id,coach_id,username,disabled_at')
                ->orderBy('sort_order')->orderBy('id')->get()->map(fn (Coach $c) => [
                    'slug' => $c->slug, 'name' => $c->name, 'role' => $c->role, 'photo' => $c->photo, 'telegram' => $c->telegram,
                    'isActive' => $c->is_active, 'hours' => $c->availabilities_count, 'account' => $c->user?->username, 'isAccountDisabled' => $c->user?->disabled_at !== null,
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'role' => ['required', 'string', 'max:80'],
        ]);
        $slug = Str::slug($data['name']) ?: 'coach';
        $base = $slug;
        for ($i = 2; Coach::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }
        $coach = Coach::create($data + ['slug' => $slug, 'sort_order' => (int) Coach::max('sort_order') + 1]);

        return redirect()->route('dashboard.coaches.profile', $coach)->with('success', 'Coach added. Fill in their profile.');
    }

    public function destroy(Coach $coach): RedirectResponse
    {
        if ($coach->payments()->exists() || CoachPay::balance($coach) != 0) {
            return back()->withErrors(['coach' => $coach->name.' has pay records, so they can\'t be removed. Hide them from the website in their profile instead.']);
        }
        PublicUpload::delete($coach->photo);
        PublicUpload::delete($coach->cover);
        File::deleteDirectory(public_path('uploads/coaches/'.$coach->slug));
        $coach->delete();

        return redirect()->route('dashboard.coaches.index')->with('success', 'Coach removed.');
    }
}
