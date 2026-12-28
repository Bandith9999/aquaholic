<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Coach;
use App\Models\CoachTimeOff;
use App\Models\Enquiry;
use App\Models\LessonType;
use App\Models\NewsPost;
use App\Models\SessionLength;
use App\Support\OpenTimes;
use App\Support\SiteContent;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/** The public website pages. */
class PageController extends Controller
{
    public function home(): Response
    {
        return $this->page('home', [
            'news' => NewsPost::forSite()->limit(4)->get()->map->toPublicArray(),
        ]);
    }

    public function about(): Response
    {
        return $this->page('about');
    }

    public function programmes(): Response
    {
        return $this->page('programmes');
    }

    public function coaches(): Response
    {
        return $this->page('coaches', [
            'coaches' => $this->activeCoaches()->map->toPublicArray(),
        ]);
    }

    public function pricing(): Response
    {
        return $this->page('pricing', [
            'lessons' => LessonType::orderBy('sort_order')->get()->map->toPublicArray(),
            'lengths' => SessionLength::minutes(),
            'packageDiscounts' => SessionLength::discounts(),
        ]);
    }

    public function news(): Response
    {
        return $this->page('news', [
            'posts' => NewsPost::forSite()->get()->map->toPublicArray(),
        ]);
    }

    public function contact(): Response
    {
        return $this->page('contact', [
            'questions' => Enquiry::published()->limit(100)->get(['id', 'question', 'answer']),
        ]);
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

        return $this->page('book', [
            'swimmers' => Auth::guard('customer')->user()?->swimmers()->orderByDesc('is_owner')->orderBy('name')->get(['id', 'name', 'is_owner']) ?? [],
            'booking' => [
                'settings' => [
                    'step' => $settings['step'],
                    'daysAhead' => $settings['days_ahead'],
                    'minNoticeHours' => $settings['min_notice_hours'],
                ],
                // sharedBy: how many families can join the same group lesson; 0 when the lesson is private
                'lessons' => LessonType::orderBy('sort_order')->get()->map(fn (LessonType $type) => [...$type->toPublicArray(), 'sharedBy' => $type->places() >= OpenTimes::SHARED_FROM ? $type->places() : 0]),
                'lengths' => SessionLength::minutes(),
                'coaches' => $coaches->map->toPublicArray(),
                'availability' => (object) $availability->all(),
                // confirmed lessons block the coach (times only: no names or contacts are sent to the browser)
                'bookings' => Booking::with('lessonType')->whereIn('status', ['confirmed', 'done'])->whereNotNull('coach_id')
                    ->whereBetween('date', [today()->toDateString(), $until])->get()
                    ->filter(fn ($b) => isset($slugs[$b->coach_id]))
                    ->map(fn (Booking $b) => [
                        'date' => $b->date->format('Y-m-d'), 'start' => substr($b->start_time, 0, 5),
                        'length' => $b->length, 'coach' => $slugs[$b->coach_id], 'lesson' => $b->lessonType?->slug,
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

    /**
     * Render a public page with its editable content (config/site-content.php).
     *
     * @param  array<string, mixed>  $props
     */
    private function page(string $component, array $props = []): Response
    {
        $page = SiteContent::forSite($component);

        return Inertia::render($component, [...$props, 'content' => $page['content'], 'translations' => [
            ...LessonType::whereNotNull('name_km')->pluck('name_km', 'name')->all(), ...$page['translations'],
        ]]);
    }
}
