<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Coach;
use App\Models\Enquiry;
use App\Models\NewsPost;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $coach = $user->coach;

        $upcoming = Booking::with(['lessonType', 'coach', 'handledBy', 'swimmer', 'customer.swimmers'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('coach_id', $coach?->id ?? 0))
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('date', '>=', today())
            ->orderBy('date')->orderBy('start_time')->limit($user->isAdmin() ? 8 : 30)->get();
        Booking::findConflicts($upcoming);

        return Inertia::render('dashboard/index', [
            'coach' => $coach?->only(['slug', 'name', 'role', 'photo']),
            'upcoming' => $upcoming->map(fn (Booking $b) => $b->toDashboardArray($user->isAdmin())),
            'coaches' => $user->isAdmin() ? Coach::orderBy('name')->get(['slug', 'name']) : [],
            'stats' => $user->isAdmin() ? [
                'pendingBookings' => Booking::where('status', 'pending')->count(),
                'notesWaiting' => Booking::noteWaiting()->count(),
                'newEnquiries' => Enquiry::where('is_handled', false)->count(),
                'coaches' => Coach::count(),
                'news' => NewsPost::count(),
            ] : null,
        ]);
    }
}
