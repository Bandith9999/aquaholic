<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Coach;
use App\Models\Enquiry;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /** What the number cards on a coach's overview count; clicking one lists those lessons. */
    private const COACH_LISTS = ['requests', 'today', 'week', 'finish', 'month'];

    public function __invoke(Request $request): Response
    {
        return $request->user()->isAdmin() ? $this->admin($request->user()) : $this->coach($request);
    }

    private function admin(User $user): Response
    {
        return $this->overview($user, $this->upcoming(Booking::query())->limit(8)->get(), [
            'coaches' => Coach::orderBy('name')->get(['slug', 'name']),
            'stats' => [
                'pendingBookings' => Booking::where('status', 'pending')->count(),
                'notesWaiting' => Booking::noteWaiting()->count(),
                'newEnquiries' => Enquiry::where('is_handled', false)->count(),
                'coaches' => Coach::count(),
                'news' => NewsPost::count(),
            ],
        ]);
    }

    private function coach(Request $request): Response
    {
        $coachId = $request->user()->coach_id;
        $show = in_array($request->query('show'), self::COACH_LISTS, true) ? $request->query('show') : null;
        $lists = collect(self::COACH_LISTS)->mapWithKeys(fn (string $list) => [$list => $this->coachLessons($coachId, $list)]);

        return $this->overview($request->user(), $show ? $lists[$show]->take(50) : $this->upcoming(Booking::where('coach_id', $coachId ?? 0))->limit(30)->get(), [
            'show' => $show,
            'coachStats' => $coachId ? $lists->map->count() : null,
        ]);
    }

    /** @return Collection<int, Booking> */
    private function coachLessons(?int $coachId, string $list): Collection
    {
        $now = now(Booking::TIMEZONE);
        $between = fn (Builder $query, Carbon $from, Carbon $to) => $query->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString());
        $lessons = Booking::where('coach_id', $coachId ?? 0)->orderBy('date')->orderBy('start_time');

        return match ($list) {
            'requests' => $lessons->where('status', 'pending')->whereDate('date', '>=', $now->toDateString())->get(),
            'today' => $between($lessons->whereIn('status', ['confirmed', 'done']), $now, $now)->get(),
            'week' => $between($lessons->whereIn('status', ['confirmed', 'done']), $now->copy()->startOfWeek(Carbon::MONDAY), $now->copy()->endOfWeek(Carbon::SUNDAY))->get(),
            'finish' => $lessons->where('status', 'confirmed')->whereDate('date', '<=', $now->toDateString())->get()->filter(fn (Booking $b) => $b->endsAt()->isPast())->values(),
            'month' => $between($lessons->where('status', 'done'), $now->copy()->startOfMonth(), $now->copy()->endOfMonth())->get(),
        };
    }

    /**
     * @param  Builder<Booking>  $lessons
     * @return Builder<Booking>
     */
    private function upcoming(Builder $lessons): Builder
    {
        return $lessons->whereIn('status', ['pending', 'confirmed'])->whereDate('date', '>=', now(Booking::TIMEZONE)->toDateString())
            ->orderBy('date')->orderBy('start_time');
    }

    /**
     * @param  Collection<int, Booking>  $lessons
     * @param  array<string, mixed>  $props
     */
    private function overview(User $user, Collection $lessons, array $props): Response
    {
        $lessons->load(['lessonType', 'coach', 'handledBy', 'swimmer', 'customer.swimmers']);
        Booking::prepareForDashboard($lessons);

        return Inertia::render('dashboard/index', [
            'coach' => $user->coach?->only(['slug', 'name', 'role', 'photo']),
            'lessons' => $lessons->map(fn (Booking $b) => $b->toDashboardArray($user->isAdmin())),
            ...$props,
        ]);
    }
}
