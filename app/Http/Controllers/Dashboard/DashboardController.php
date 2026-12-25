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

        $upcoming = Booking::with(['lessonType', 'coach'])
            ->when(! $user->isAdmin(), fn ($q) => $q->where('coach_id', $coach?->id ?? 0))
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('date', '>=', today())
            ->orderBy('date')->orderBy('start_time')->limit(8)->get()
            ->map(fn (Booking $b) => [
                'id' => $b->id, 'ref' => $b->ref, 'status' => $b->status,
                'date' => $b->date->format('Y-m-d'), 'start' => substr($b->start_time, 0, 5), 'length' => $b->length,
                'lesson' => $b->lessonType?->name, 'coach' => $b->coach?->name ?? 'Any coach', 'customer' => $b->customer_name,
            ]);

        return Inertia::render('dashboard/index', [
            'coach' => $coach?->only(['slug', 'name', 'role', 'photo']),
            'upcoming' => $upcoming,
            'stats' => $user->isAdmin() ? [
                'pendingBookings' => Booking::where('status', 'pending')->count(),
                'newEnquiries' => Enquiry::where('is_handled', false)->count(),
                'coaches' => Coach::count(),
                'news' => NewsPost::count(),
            ] : null,
        ]);
    }
}
