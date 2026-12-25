<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Coach;
use App\Models\CoachTimeOff;
use App\Models\LessonType;
use App\Models\NewsPost;
use Inertia\Inertia;
use Inertia\Response;

/** The public website pages. */
class PageController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('home', [
            'news' => NewsPost::forSite()->limit(4)->get()->map->toPublicArray(),
        ]);
    }

    public function about(): Response
    {
        return Inertia::render('about');
    }

    public function programmes(): Response
    {
        return Inertia::render('programmes');
    }

    public function coaches(): Response
    {
        return Inertia::render('coaches', [
            'coaches' => $this->activeCoaches()->map->toPublicArray(),
        ]);
    }

    public function pricing(): Response
    {
        return Inertia::render('pricing', [
            'lessons' => LessonType::orderBy('sort_order')->get()->map->toPublicArray(),
            'lengths' => config('aquaholic.lengths'),
            'packageDiscounts' => config('aquaholic.package_discounts'),
        ]);
    }

    public function news(): Response
    {
        return Inertia::render('news', [
            'posts' => NewsPost::forSite()->get()->map->toPublicArray(),
        ]);
    }

    public function contact(): Response
    {
        return Inertia::render('contact');
    }

    public function book(): Response
    {
        $settings = config('aquaholic.booking');
        $coaches = $this->activeCoaches()->load('availabilities');
        $until = now()->addDays($settings['days_ahead'] + 1)->toDateString();

        // weekly hours, by coach slug and weekday: { puch: { sat: [['08:00', '12:00']] } }
        $availability = $coaches->mapWithKeys(fn (Coach $c) => [
            $c->slug => $c->availabilities->groupBy('weekday')->map(fn ($rows) => $rows
                ->map(fn ($r) => [substr($r->start_time, 0, 5), substr($r->end_time, 0, 5)])->values()),
        ])->filter(fn ($days) => $days->isNotEmpty());

        $slugs = $coaches->pluck('slug', 'id');

        return Inertia::render('book', [
            'booking' => [
                'settings' => [
                    'example' => $settings['example'],
                    'step' => $settings['step'],
                    'daysAhead' => $settings['days_ahead'],
                    'minNoticeHours' => $settings['min_notice_hours'],
                ],
                'lessons' => LessonType::orderBy('sort_order')->get()->map->toPublicArray(),
                'lengths' => config('aquaholic.lengths'),
                'coaches' => $coaches->map->toPublicArray(),
                'availability' => (object) $availability->all(),
                // confirmed lessons block the coach (times only: no names or contacts are sent to the browser)
                'bookings' => Booking::where('status', 'confirmed')->whereNotNull('coach_id')
                    ->whereBetween('date', [today()->toDateString(), $until])->get()
                    ->filter(fn ($b) => isset($slugs[$b->coach_id]))
                    ->map(fn (Booking $b) => [
                        'date' => $b->date->format('Y-m-d'), 'start' => substr($b->start_time, 0, 5),
                        'length' => $b->length, 'coach' => $slugs[$b->coach_id],
                    ])->values(),
                'timeOff' => CoachTimeOff::whereBetween('date', [today()->toDateString(), $until])->get()
                    ->filter(fn ($o) => isset($slugs[$o->coach_id]))
                    ->map(fn (CoachTimeOff $o) => array_filter([
                        'coach' => $slugs[$o->coach_id], 'date' => $o->date->format('Y-m-d'),
                        'from' => $o->start_time ? substr($o->start_time, 0, 5) : null,
                        'to' => $o->end_time ? substr($o->end_time, 0, 5) : null,
                    ]))->values(),
            ],
        ]);
    }

    private function activeCoaches()
    {
        return Coach::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
    }
}
