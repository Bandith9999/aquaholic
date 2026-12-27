<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coach;
use App\Support\CoachPay;
use App\Support\PublicUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\File;

/** Admin: remove a coach. They are listed and added with their account in UserController; profiles are edited in CoachProfileController. */
class CoachController extends Controller
{
    public function destroy(Coach $coach): RedirectResponse
    {
        if ($coach->payments()->exists() || CoachPay::balance($coach) != 0) {
            return back()->withErrors(['coach' => $coach->name.' has pay records, so they can\'t be removed. Hide them from the website in their profile instead.']);
        }
        PublicUpload::delete($coach->photo);
        PublicUpload::delete($coach->cover);
        File::deleteDirectory(public_path('uploads/coaches/'.$coach->slug));
        $coach->delete();

        return redirect()->route('dashboard.users.index')->with('success', 'Coach removed.');
    }
}
