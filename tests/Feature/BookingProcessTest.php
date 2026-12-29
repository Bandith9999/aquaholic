<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\Customer;
use App\Models\LessonType;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class BookingProcessTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    /** @param  array<string, mixed>  $attributes */
    private function booking(string $ref, array $attributes = [], string $coach = 'puch', string $lesson = 'private'): Booking
    {
        return Booking::create([
            'ref' => $ref, 'lesson_type_id' => LessonType::where('slug', $lesson)->value('id'),
            'coach_id' => Coach::where('slug', $coach)->value('id'), 'date' => '2030-01-15', 'start_time' => '16:00', 'length' => 60,
            'status' => 'pending', 'customer_name' => 'Swimmer '.$ref, 'contact' => '012345678', ...$attributes,
        ]);
    }

    public function test_cancelling_needs_who_and_why(): void
    {
        $booking = $this->booking('A');

        $this->actingAs($this->admin)->put("/dashboard/bookings/{$booking->id}", ['status' => 'cancelled'])
            ->assertSessionHasErrors(['cancelled_by', 'cancel_reason']);
        $this->assertSame('pending', $booking->refresh()->status);
    }

    public function test_cancelling_records_who_why_and_the_account(): void
    {
        $booking = $this->booking('A', ['status' => 'confirmed']);

        $this->actingAs($this->admin)->put("/dashboard/bookings/{$booking->id}", [
            'status' => 'cancelled', 'cancelled_by' => 'coach', 'cancel_reason' => 'Sick',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get('/dashboard/bookings?status=cancelled')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('bookings.data.0.cancelledBy', 'coach')
            ->where('bookings.data.0.cancelReason', 'Sick')
            ->where('bookings.data.0.coach', 'puch')
            ->where('bookings.data.0.handledBy', $this->admin->name));
    }

    public function test_reopening_clears_the_cancellation(): void
    {
        $booking = $this->booking('A', ['status' => 'cancelled', 'cancelled_by' => 'club', 'cancel_reason' => 'Pool closed']);

        $this->actingAs($this->admin)->put("/dashboard/bookings/{$booking->id}", ['status' => 'confirmed', 'coach' => 'puch'])->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(['confirmed', null, null], [$booking->status, $booking->cancelled_by, $booking->cancel_reason]);
    }

    public function test_confirming_needs_a_coach_who_is_free(): void
    {
        $this->booking('A', ['status' => 'confirmed']);
        $overlapping = $this->booking('B', ['start_time' => '16:30']);
        $after = $this->booking('C', ['start_time' => '17:00']);
        $confirm = fn (Booking $b, ?string $coach) => $this->actingAs($this->admin)
            ->put("/dashboard/bookings/{$b->id}", ['status' => 'confirmed', 'coach' => $coach]);

        $confirm($overlapping, null)->assertSessionHasErrors('coach');
        $confirm($overlapping, 'puch')->assertSessionHasErrors('coach');
        $this->assertSame('pending', $overlapping->refresh()->status);
        $confirm($overlapping, 'imra')->assertSessionHasNoErrors();
        $this->assertSame('imra', $overlapping->refresh()->coach->slug);
        $confirm($after, 'puch')->assertSessionHasNoErrors();
    }

    public function test_coach_on_time_off_cannot_be_confirmed(): void
    {
        $booking = $this->booking('A');
        $booking->coach->timeOffs()->create(['date' => '2030-01-15']);

        $this->actingAs($this->admin)->put("/dashboard/bookings/{$booking->id}", ['status' => 'confirmed', 'coach' => 'puch'])
            ->assertSessionHasErrors('coach');
    }

    public function test_only_swimmers_of_one_parent_can_share_a_group_lesson(): void
    {
        [$parent, $other] = Customer::factory()->count(2)->create();
        $this->booking('A', ['status' => 'confirmed', 'customer_id' => $parent->id], lesson: 'group');
        $sibling = $this->booking('B', ['customer_id' => $parent->id], lesson: 'group');
        $stranger = $this->booking('C', ['customer_id' => $other->id], lesson: 'group');
        $noAccount = $this->booking('D', lesson: 'group');

        $confirm = fn (Booking $booking) => $this->actingAs($this->admin)->put("/dashboard/bookings/{$booking->id}", ['status' => 'confirmed', 'coach' => 'puch']);
        $confirm($stranger)->assertSessionHasErrors('coach');
        $confirm($noAccount)->assertSessionHasErrors('coach');
        $confirm($sibling)->assertSessionHasNoErrors();
    }

    public function test_choosing_a_coach_confirms_a_lesson_that_had_none(): void
    {
        $booking = $this->booking('A', ['coach_id' => null]);

        $this->actingAs($this->admin)->get('/dashboard/bookings?status=pending')->assertInertia(fn (AssertableInertia $page) => $page->where('needsCoach', 1)->has('bookings.data', 1));
        $this->put("/dashboard/bookings/{$booking->id}", ['status' => 'pending', 'coach' => 'puch'])->assertSessionHasErrors('status');
        $this->put("/dashboard/bookings/{$booking->id}", ['status' => 'confirmed', 'coach' => 'puch'])->assertSessionHasNoErrors();
        $this->get('/dashboard/bookings')->assertInertia(fn (AssertableInertia $page) => $page->where('needsCoach', 0));

        $booking->refresh();
        $this->assertSame(['confirmed', 'puch'], [$booking->status, $booking->coach->slug]);
    }

    public function test_coach_can_confirm_and_cancel_their_own_lesson(): void
    {
        $booking = $this->booking('A');
        $coach = $this->coachUser('puch');

        // a coach can't pass the lesson to someone else
        $this->actingAs($coach)->put("/dashboard/bookings/{$booking->id}", ['status' => 'confirmed', 'coach' => 'imra'])->assertSessionHasNoErrors();
        $booking->refresh();
        $this->assertSame(['confirmed', 'puch', $coach->id], [$booking->status, $booking->coach->slug, $booking->handled_by_id]);

        $this->actingAs($coach)->put("/dashboard/bookings/{$booking->id}", ['status' => 'cancelled'])->assertSessionHasErrors('cancel_reason');
        $this->actingAs($coach)->put("/dashboard/bookings/{$booking->id}", [
            'status' => 'cancelled', 'cancelled_by' => 'coach', 'cancel_reason' => 'Sick',
        ])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $booking->refresh()->status);
    }

    public function test_confirming_one_of_two_requests_asks_admins_for_a_new_coach_for_the_other(): void
    {
        [$first, $second] = [$this->booking('A'), $this->booking('B', ['start_time' => '16:30'])];
        $this->booking('C', ['start_time' => '17:30']); // right after B
        $this->booking('D', coach: 'imra');
        $puch = User::factory()->create(['role' => 'coach', 'coach_id' => $first->coach_id]);
        $calendar = '/dashboard/coaches/puch/schedule?date=2030-01-15';

        $this->actingAs($puch)->get($calendar)->assertInertia(fn (AssertableInertia $page) => $page->has('calendar.bookings', 3)
            ->where('calendar.bookings', fn ($rows) => $rows->every(fn ($row) => $row['conflict'] === null)));

        $this->put("/dashboard/bookings/{$first->id}", ['status' => 'confirmed'])
            ->assertSessionHas('success', 'Booking A confirmed. 1 other lesson at this time needs a new coach: the admin has been told.');
        $this->get($calendar)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('calendar.bookings.0.conflict', null)->where('calendar.bookings.1.conflict.with', ['Swimmer A, 16:00 – 17:00']));
        $this->put("/dashboard/bookings/{$second->id}", ['status' => 'confirmed'])->assertSessionHasErrors('coach');

        $notice = $this->admin->notifications()->get()->firstWhere('data.title', 'Choose a new coach: Puch is busy');
        $this->assertStringStartsWith('Swimmer B,', $notice->data['body']);
        $this->assertCount(2, $this->admin->notifications); // that one, and A being confirmed
        $this->actingAs($this->admin)->get($notice->data['url'])->assertInertia(fn (AssertableInertia $page) => $page
            ->where('assign.id', $second->id)->where('assign.conflict.free', fn ($free) => ! $free->contains('puch') && $free->contains('manith')));

        // with a new coach it is an ordinary lesson
        $this->put("/dashboard/bookings/{$second->id}", ['status' => 'confirmed', 'coach' => 'manith'])->assertSessionHasNoErrors();
        $this->get('/dashboard/bookings?status=all')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('bookings.data', fn ($rows) => $rows->every(fn ($row) => $row['conflict'] === null)));
    }

    public function test_admin_and_the_coach_can_move_a_lesson_and_the_others_are_told(): void
    {
        $lesson = $this->booking('A', ['status' => 'confirmed']);
        $puch = User::factory()->create(['role' => 'coach', 'coach_id' => $lesson->coach_id, 'name' => 'Puch']);
        $url = "/dashboard/bookings/{$lesson->id}/schedule";
        $titles = fn (User $user) => $user->notifications()->get()->pluck('data.title')->all();

        $this->actingAs($puch)->put($url, ['date' => '2030-01-17', 'start' => '09:00'])->assertSessionHas('success', 'Booking A moved to Thu 17 Jan, 09:00.');
        $lesson->refresh();
        $this->assertSame(['2030-01-17', '09:00', 'confirmed'], [$lesson->date->format('Y-m-d'), substr($lesson->start_time, 0, 5), $lesson->status]);
        $this->assertSame([['Lesson moved'], []], [$titles($this->admin), $titles($puch)]);
        $this->assertSame('Swimmer A, Thu 17 Jan at 09:00. Was Tue 15 Jan at 16:00. Moved by Puch', $this->admin->notifications()->sole()->data['body']);

        $this->actingAs($this->admin)->put($url, ['date' => '2030-01-18', 'start' => '09:00'])->assertSessionHasNoErrors();
        $this->assertSame([['Lesson moved'], ['Lesson moved']], [$titles($this->admin), $titles($puch)]);

        // a coach cancelling is told to the admins as well
        $this->actingAs($puch)->put("/dashboard/bookings/{$lesson->id}", ['status' => 'cancelled', 'cancelled_by' => 'coach', 'cancel_reason' => 'Sick']);
        $this->assertContains('Lesson cancelled', $titles($this->admin));
        $this->put($url, ['date' => '2030-01-19', 'start' => '09:00'])->assertForbidden();
        $this->actingAs($this->admin)->put($url, ['date' => '2030-01-19', 'start' => '09:00'])->assertSessionHasErrors('date');
    }

    public function test_a_lesson_only_moves_to_a_free_time_that_has_not_passed(): void
    {
        $lesson = $this->booking('A', ['status' => 'confirmed']);
        $this->booking('B', ['status' => 'confirmed', 'start_time' => '18:00']);
        $waiting = $this->booking('C', ['start_time' => '10:00']);
        $other = User::factory()->create(['role' => 'coach', 'coach_id' => Coach::where('slug', 'imra')->value('id')]);
        $url = "/dashboard/bookings/{$lesson->id}/schedule";

        $this->put($url, ['date' => '2030-01-15', 'start' => '10:00'])->assertRedirect('/login');
        $this->actingAs($other)->put($url, ['date' => '2030-01-15', 'start' => '10:00'])->assertForbidden();
        $this->actingAs($this->admin);
        foreach ([['2030-01-15', '18:30'], ['2030-01-15', '16:00'], ['2020-01-15', '10:00'], ['soon', '10:00']] as [$date, $start]) {
            $this->put($url, ['date' => $date, 'start' => $start])->assertSessionHasErrors('date');
        }
        $this->assertSame('16:00', substr($lesson->refresh()->start_time, 0, 5));

        // moving onto a request's time leaves that request without a coach
        $this->put($url, ['date' => '2030-01-15', 'start' => '10:30'])->assertSessionHas('success', 'Booking A moved to Tue 15 Jan, 10:30. 1 other lesson at this time needs a new coach.');
        $this->assertStringEndsWith('assign='.$waiting->id, $this->admin->notifications()->sole()->data['url']);
    }

    public function test_a_coachs_overview_counts_and_lists_their_own_lessons(): void
    {
        $this->travelTo('2030-01-15 11:00:00'); // Tuesday 18:00 in Phnom Penh
        $puch = User::factory()->create(['role' => 'coach', 'coach_id' => Coach::where('slug', 'puch')->value('id')]);
        $this->booking('REQUEST', ['date' => '2030-01-20']);
        $this->booking('OLD REQUEST', ['date' => '2030-01-02']);
        $this->booking('ENDED', ['status' => 'confirmed']);
        $this->booking('TONIGHT', ['status' => 'confirmed', 'start_time' => '19:00']);
        $this->booking('DONE', ['status' => 'done', 'date' => '2030-01-14']);
        $this->booking('LAST MONTH', ['status' => 'done', 'date' => '2029-12-31']);
        $this->booking('NEXT WEEK', ['status' => 'confirmed', 'date' => '2030-01-21']);
        $this->booking('CANCELLED', ['status' => 'cancelled']);
        $this->booking('IMRA', ['status' => 'confirmed'], coach: 'imra');

        $lists = ['today' => ['ENDED', 'TONIGHT'], 'week' => ['DONE', 'ENDED', 'TONIGHT'], 'finish' => ['ENDED'], 'month' => ['DONE'],
            'nonsense' => ['ENDED', 'TONIGHT', 'REQUEST', 'NEXT WEEK']];
        foreach ($lists as $show => $refs) {
            $this->actingAs($puch)->get('/dashboard?show='.$show)->assertInertia(fn (AssertableInertia $page) => $page
                ->where('coachStats', fn ($stats) => $stats->all() === ['today' => 2, 'week' => 3, 'finish' => 1, 'month' => 1])
                ->where('lessons', fn ($rows) => $rows->pluck('ref')->all() === $refs)->missing('stats'));
        }
        $this->actingAs($this->admin)->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->has('stats')->missing('coachStats'));
    }

    public function test_requests_of_one_parent_for_a_group_lesson_are_not_a_conflict(): void
    {
        $parent = Customer::factory()->create();
        $first = $this->booking('A', ['customer_id' => $parent->id], lesson: 'group');
        $this->booking('B', ['customer_id' => $parent->id], lesson: 'group');

        $this->actingAs($this->admin)->get('/dashboard/bookings?status=pending')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('bookings.data.0.conflict', null)->where('bookings.data.1.conflict', null));
        $this->put("/dashboard/bookings/{$first->id}", ['status' => 'confirmed', 'coach' => 'puch'])->assertSessionHas('success', 'Booking A confirmed.');
        $this->assertCount(0, $this->admin->notifications);
    }

    public function test_upcoming_keeps_earlier_lessons_until_they_are_finished(): void
    {
        $this->travelTo('2030-01-15');
        $this->booking('NEXT', ['status' => 'confirmed', 'date' => '2030-01-20']);
        $this->booking('LATER', ['status' => 'confirmed', 'date' => '2030-02-04']);
        $this->booking('UNFINISHED', ['status' => 'confirmed', 'date' => '2030-01-10']);
        $this->booking('FINISHED', ['status' => 'done', 'date' => '2030-01-10']);
        $this->booking('OLD REQUEST', ['date' => '2030-01-10']);

        $this->actingAs($this->admin)->get('/dashboard/bookings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('bookings.data', fn ($rows) => $rows->pluck('ref')->all() === ['UNFINISHED', 'NEXT'])
            ->where('week', ['from' => '2030-01-14', 'to' => '2030-01-20', 'isNow' => true, 'previous' => null, 'next' => '2030-01-21']));
    }

    public function test_upcoming_is_shown_week_by_week(): void
    {
        $this->travelTo('2030-01-15');
        $this->booking('SUNDAY', ['status' => 'confirmed', 'date' => '2030-01-27']);
        $this->booking('LATER', ['status' => 'confirmed', 'date' => '2030-02-04']);
        $shows = fn (string $query, array $refs, string $from, ?string $previous, ?string $next) => $this->actingAs($this->admin)->get('/dashboard/bookings'.$query)
            ->assertInertia(fn (AssertableInertia $page) => $page->where('bookings.data', fn ($rows) => $rows->pluck('ref')->all() === $refs)
                ->where('week.from', $from)->where('week.previous', $previous)->where('week.next', $next));

        $shows('', ['SUNDAY'], '2030-01-21', '2030-01-14', '2030-01-28'); // nothing this week, so the first week with lessons
        $shows('?date=2030-01-14', [], '2030-01-14', null, '2030-01-21');
        $shows('?date=2030-01-30', [], '2030-01-28', '2030-01-21', '2030-02-04');
        $shows('?date=2030-02-04', ['LATER'], '2030-02-04', '2030-01-28', null);
        $shows('?date=2020-01-01', [], '2030-01-14', null, '2030-01-21');
        $shows('?date=nonsense', ['SUNDAY'], '2030-01-21', '2030-01-14', '2030-01-28');
        $this->get('/dashboard/bookings?status=all')->assertInertia(fn (AssertableInertia $page) => $page->where('week', null)->has('bookings.data', 2));
    }

    public function test_coach_cannot_double_book_themselves(): void
    {
        $this->booking('A', ['status' => 'confirmed']);
        $booking = $this->booking('B');

        $this->actingAs($this->coachUser('puch'))->put("/dashboard/bookings/{$booking->id}", ['status' => 'confirmed'])
            ->assertSessionHasErrors('coach');
    }

    public function test_coach_cannot_change_other_unassigned_or_cancelled_bookings(): void
    {
        $coach = $this->coachUser('puch');
        $bookings = [$this->booking('A', coach: 'imra'), $this->booking('B', ['coach_id' => null]), $this->booking('C', ['status' => 'cancelled'])];

        foreach ($bookings as $booking) {
            $this->actingAs($coach)->put("/dashboard/bookings/{$booking->id}", ['status' => 'confirmed'])->assertForbidden();
        }
        $own = $this->booking('D');
        $this->actingAs($coach)->put("/dashboard/bookings/{$own->id}", ['status' => 'pending'])->assertSessionHasErrors('status');
        $this->actingAs($coach)->delete("/dashboard/bookings/{$own->id}")->assertForbidden();
    }

    public function test_location_is_optional_on_a_website_request(): void
    {
        $this->travelTo('2030-01-10');
        $request = ['lesson_type' => 'private', 'length' => 60, 'date' => '2030-01-15', 'start' => '16:00', 'coach' => 'puch', 'name' => 'Dara', 'swimmer_name' => 'Dara', 'contact' => '012345678'];

        $this->sendAsUser('/bookings', [...$request, 'ref' => 'AQ-300115-AAA'])->assertCreated();
        $this->sendAsUser('/bookings', [...$request, 'ref' => 'AQ-300115-BBB', 'start' => '17:00', 'location' => 'Olympic pool'])->assertCreated();

        $this->assertSame([null, 'Olympic pool'], Booking::orderBy('ref')->pluck('location')->all());
    }

    public function test_admin_and_the_lessons_coach_can_set_or_clear_the_location(): void
    {
        $booking = $this->booking('A');

        $this->actingAs($this->coachUser('imra'))->put("/dashboard/bookings/{$booking->id}/location", ['location' => 'X'])->assertForbidden();
        $this->actingAs($this->coachUser('puch'))->put("/dashboard/bookings/{$booking->id}/location", ['location' => 'Olympic pool'])->assertSessionHasNoErrors();
        $this->assertSame(['Olympic pool', 'pending'], [$booking->refresh()->location, $booking->status]);
        $this->actingAs($this->admin)->put("/dashboard/bookings/{$booking->id}/location", ['location' => ''])->assertSessionHasNoErrors();
        $this->assertNull($booking->refresh()->location);
    }

    public function test_location_can_be_a_long_google_maps_link(): void
    {
        $booking = $this->booking('A');
        $link = 'https://www.google.com/maps/place/Olympic+Pool/@11.5583,104.9121,17z/data='.str_repeat('a', 400);

        $this->actingAs($this->admin)->put("/dashboard/bookings/{$booking->id}/location", ['location' => $link])->assertSessionHasNoErrors();
        $this->assertSame($link, $booking->refresh()->location);
    }

    public function test_schedule_page_shows_only_that_coachs_lessons_and_hours(): void
    {
        $this->booking('A', ['status' => 'confirmed']);
        $this->booking('B');
        $this->booking('C', [], 'imra');
        $url = '/dashboard/coaches/puch/schedule?date=2030-01-15&coach=imra';

        foreach ([$this->admin, $this->coachUser('puch')] as $user) {
            $this->actingAs($user)->get($url)->assertInertia(fn (AssertableInertia $page) => $page
                ->component('dashboard/coach-schedule')
                ->where('calendar.selected', 'puch')
                ->where('calendar.bookings', fn ($bookings) => collect($bookings)->pluck('ref')->sort()->values()->all() === ['A', 'B'])
                ->has('calendar.hours', Coach::where('slug', 'puch')->first()->availabilities()->count()));
        }
        $this->actingAs($this->coachUser('imra'))->get($url)->assertForbidden();
    }

    /** @return array<string, mixed> */
    private function newBooking(array $changes = []): array
    {
        return ['name' => 'Dara', 'contact' => '012345678', 'lesson_type' => 'private', 'length' => 60, 'date' => '2030-01-15',
            'start' => '16:00', 'status' => 'confirmed', ...$changes];
    }

    public function test_only_admins_get_the_price_for_a_receipt_by_hand(): void
    {
        $this->actingAs($this->admin)->post('/dashboard/bookings', $this->newBooking(['coach' => 'puch']))->assertSessionHasNoErrors();
        $price = LessonType::firstWhere('slug', 'private')->totalFor(60);
        $this->assertGreaterThan(0, $price);

        $this->get('/dashboard/bookings?status=all')->assertInertia(fn (AssertableInertia $page) => $page->where('bookings.data.0.total', fn ($total) => (float) $total === $price)
            ->where('bookings.data.0.price', null));
        $this->actingAs(User::factory()->create(['role' => 'coach', 'coach_id' => Coach::firstWhere('slug', 'puch')->id]))
            ->get('/dashboard/coaches/puch/schedule?date=2030-01-15')->assertInertia(fn (AssertableInertia $page) => $page->has('calendar.bookings', 1)->missing('calendar.bookings.0.total'));
    }

    public function test_admin_can_add_a_booking_by_hand(): void
    {
        $this->actingAs($this->admin)->post('/dashboard/bookings', $this->newBooking())->assertSessionHasErrors('coach');
        $this->actingAs($this->admin)->post('/dashboard/bookings', $this->newBooking(['coach' => 'puch', 'location' => 'Olympic pool']))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post('/dashboard/bookings', $this->newBooking(['coach' => 'imra', 'status' => 'pending']))->assertSessionHasNoErrors(); // confirmed whatever is sent
        // the coach is already busy then
        $this->actingAs($this->admin)->post('/dashboard/bookings', $this->newBooking(['coach' => 'puch', 'start' => '16:30']))->assertSessionHasErrors('coach');

        [$confirmed, $second] = Booking::orderBy('id')->get();
        $this->assertSame(['confirmed', 'puch', 'Olympic pool'], [$confirmed->status, $confirmed->coach->slug, $confirmed->location]);
        $this->assertMatchesRegularExpression('/^AQ-300115-[A-Z0-9]{3}$/', $confirmed->ref);
        $this->assertSame(['confirmed', 'imra'], [$second->status, $second->coach->slug]);
        $this->assertSame(2, Booking::count());
    }

    public function test_a_weekly_booking_goes_on_until_it_is_stopped(): void
    {
        $this->travelTo('2030-01-14 08:00'); // 12 weeks ahead is 8 April
        $coach = $this->coachUser('puch');
        $this->booking('BUSY', ['status' => 'confirmed', 'date' => '2030-01-29', 'start_time' => '16:30']);
        $weekly = fn () => Booking::whereNot('ref', 'BUSY')->orderBy('date')->get();

        $this->actingAs($this->admin)->post('/dashboard/bookings', $this->newBooking(['coach' => 'puch', 'weekly' => true, 'location' => 'Olympic pool']))
            ->assertSessionHas('success', 'Weekly lesson added, every Tuesday. Not booked, because the coach is busy: 29 Jan.');

        $this->assertCount(11, $weekly()); // 15 January to 2 April, without 29 January
        $this->assertSame('2030-04-02', $weekly()->last()->date->format('Y-m-d'));
        $this->assertSame([['confirmed', $coach->coach_id, '16:00', 'Olympic pool', 'Dara']], $weekly()->map(fn (Booking $b) => [$b->status, $b->coach_id, substr($b->start_time, 0, 5), $b->location, $b->customer_name])->unique()->values()->all());
        $this->assertSame('New weekly lesson booked', $coach->notifications()->sole()->data['title']); // one message, not eleven

        // the next weeks are added every night, once
        $this->travelTo('2030-01-29 01:00');
        $this->artisan('lessons:repeat')->assertSuccessful();
        $this->artisan('lessons:repeat')->assertSuccessful();
        $this->assertCount(14, $weekly());
        $this->assertSame('2030-04-23', $weekly()->last()->date->format('Y-m-d'));

        // stopped after the lesson on 5 February: the ones before it stay
        $lesson = $weekly()->first(fn (Booking $b) => $b->date->format('Y-m-d') === '2030-02-05');
        $this->actingAs($this->coachUser('imra'))->delete("/dashboard/bookings/{$lesson->id}/weekly")->assertForbidden();
        $this->actingAs($coach)->delete("/dashboard/bookings/{$lesson->id}/weekly")->assertSessionHas('success', 'Weekly booking stopped. The last lesson is Tue 5 Feb 2030.');
        $this->assertSame(['2030-01-15', '2030-01-22', '2030-02-05'], $weekly()->map(fn (Booking $b) => $b->date->format('Y-m-d'))->all());
        $this->assertContains('Weekly lesson stopped', $this->admin->notifications()->get()->pluck('data.title'));
        $this->artisan('lessons:repeat')->assertSuccessful();
        $this->assertCount(3, $weekly());
    }

    public function test_one_booking_by_hand_can_have_more_days(): void
    {
        $this->travelTo('2030-01-14 08:00');
        $coach = $this->coachUser('puch');
        $add = fn (array $more, array $changes = []) => $this->actingAs($this->admin)->post('/dashboard/bookings', $this->newBooking(['coach' => 'puch', 'more' => $more, ...$changes]));

        $add([['date' => '2030-01-19', 'start' => '09:00'], ['date' => '2030-01-17', 'start' => '16:00']])
            ->assertSessionHas('success', '3 lessons added: Tue 15 Jan, Thu 17 Jan and Sat 19 Jan.');
        $this->assertSame(['2030-01-15 16:00', '2030-01-17 16:00', '2030-01-19 09:00'], Booking::orderBy('date')->get()->map(fn (Booking $b) => $b->startsAt()->format('Y-m-d H:i'))->all());
        $this->assertCount(3, Booking::pluck('ref')->unique());
        $this->assertStringEndsWith('Also Thu 17 Jan at 16:00 and Sat 19 Jan at 09:00', $coach->notifications()->sole()->data['body']); // one message

        // one day that is not possible and nothing is booked
        $add([['date' => '2030-01-17', 'start' => '16:30']], ['date' => '2030-01-22'])->assertSessionHasErrors(['coach' => 'Thu 17 Jan: Puch already has a lesson at 16:00 (Dara).']);
        $add([['date' => '2030-01-22', 'start' => '16:00']], ['date' => '2030-01-22'])->assertSessionHasErrors('more.0.date');
        $add([['date' => '2030-01-29', 'start' => '16:00']], ['date' => '2030-01-22', 'weekly' => true])->assertSessionHasErrors('more.0.date'); // the same weekday
        $add([['date' => '', 'start' => '']], ['date' => '2030-01-22'])->assertSessionHasErrors(['more.0.date', 'more.0.start']);
        $this->assertSame(3, Booking::count());
    }

    public function test_every_week_on_more_days_is_stopped_for_each_day(): void
    {
        $this->travelTo('2030-01-14 08:00');
        $this->actingAs($this->admin)->post('/dashboard/bookings', $this->newBooking(['coach' => 'puch', 'weekly' => true, 'more' => [['date' => '2030-01-17', 'start' => '10:00']]]))
            ->assertSessionHas('success', 'Weekly lesson added, every Tuesday and Thursday.');
        $this->assertSame([12, 12], [Booking::where('start_time', 'like', '16:00%')->count(), Booking::where('start_time', 'like', '10:00%')->count()]);

        $tuesday = Booking::orderBy('date')->first();
        $this->delete("/dashboard/bookings/{$tuesday->id}/weekly")->assertSessionHasNoErrors();
        $this->assertSame([1, 12], [Booking::where('start_time', 'like', '16:00%')->count(), Booking::where('start_time', 'like', '10:00%')->count()]);
    }

    public function test_earlier_locations_are_suggested_for_the_next_booking(): void
    {
        $parent = Customer::factory()->create(['phone' => '012345678']);
        $this->booking('A', ['customer_id' => $parent->id, 'contact' => '@dara', 'location' => 'Olympic pool']);
        $this->booking('B', ['contact' => '012345678', 'location' => 'Home, Toul Kork'], 'imra');
        $this->booking('C', ['customer_id' => $parent->id, 'location' => 'Olympic pool']);
        $this->booking('D', ['contact' => '099888777', 'location' => 'Another family']);
        $suggested = fn (string $contact) => $this->getJson('/dashboard/bookings/places?'.http_build_query(['contact' => $contact]))->assertOk()->collect()->pluck('location')->all();

        $this->actingAs($this->admin);
        $this->assertSame(['Olympic pool', 'Home, Toul Kork'], $suggested('+855 12 345 678')); // the newest first, each once
        $this->assertSame(['Olympic pool'], $suggested('@dara'));
        $this->assertSame([], $suggested('011222333'));
        $this->actingAs($this->coachUser('imra'));
        $this->assertSame(['Home, Toul Kork'], $suggested('012345678')); // only from their own lessons

        $this->get('/book')->assertInertia(fn (AssertableInertia $page) => $page->where('places', []));
        $this->actingAs($parent, 'customer')->get('/book')->assertInertia(fn (AssertableInertia $page) => $page->where('places', [['location' => 'Olympic pool', 'name' => null]]));
    }

    public function test_a_parent_cannot_book_every_week(): void
    {
        $this->travelTo('2030-01-10');
        $this->sendAsUser('/bookings', [...$this->newBooking(['coach' => 'puch', 'weekly' => true, 'swimmer_name' => 'Dara']), 'ref' => 'AQ-300115-AAA'])->assertCreated();

        $this->artisan('lessons:repeat')->assertSuccessful();
        $this->assertSame([null], Booking::pluck('weekly_booking_id')->all());
    }

    public function test_a_weekly_lesson_can_be_changed_on_its_own_and_is_not_booked_when_the_first_time_is_taken(): void
    {
        $this->travelTo('2030-01-14 08:00');
        $this->actingAs($this->admin)->post('/dashboard/bookings', $this->newBooking(['coach' => 'puch', 'weekly' => true]))->assertSessionHasNoErrors();
        $this->post('/dashboard/bookings', $this->newBooking(['coach' => 'puch', 'weekly' => true, 'start' => '16:30']))->assertSessionHasErrors('coach');
        $this->assertSame(12, Booking::count());

        [$first, $second] = Booking::orderBy('date')->get();
        $this->put("/dashboard/bookings/{$first->id}", ['status' => 'cancelled', 'cancelled_by' => 'swimmer', 'cancel_reason' => 'Sick'])->assertSessionHasNoErrors();
        $this->put("/dashboard/bookings/{$second->id}", ['status' => 'confirmed', 'coach' => 'imra'])->assertSessionHasNoErrors();
        $this->assertSame(11, Booking::where('status', 'confirmed')->count());

        // the coach who takes over one lesson can't stop the others
        $this->actingAs($this->coachUser('imra'))->delete("/dashboard/bookings/{$second->id}/weekly")->assertForbidden();
        $this->travelTo('2030-01-29 01:00');
        $this->artisan('lessons:repeat')->assertSuccessful();
        $this->assertSame('puch', Booking::latest('id')->first()->coach->slug);
    }

    public function test_coach_can_add_a_booking_only_for_themselves(): void
    {
        $coach = $this->coachUser('puch');

        $this->actingAs($coach)->post('/dashboard/bookings', $this->newBooking(['coach' => 'imra']))->assertSessionHasNoErrors();
        $this->assertSame('puch', Booking::sole()->coach->slug);
        $this->assertSame('New lesson booked', $this->admin->notifications()->sole()->data['title']);
        $this->assertSame(0, $coach->notifications()->count());

        $unlinked = User::factory()->create(['role' => 'coach']);
        $this->actingAs($unlinked)->post('/dashboard/bookings', $this->newBooking())->assertForbidden();
    }

    private function coachUser(string $slug): User
    {
        return User::factory()->create(['role' => 'coach', 'coach_id' => Coach::where('slug', $slug)->value('id')]);
    }

    public function test_admin_calendar_shows_every_coach_or_one(): void
    {
        $this->booking('A');
        $this->booking('B', coach: 'imra');
        $this->booking('C', ['status' => 'cancelled']);
        $this->booking('D', ['date' => '2030-01-29']);

        $this->actingAs($this->admin)->get('/dashboard/calendar?date=2030-01-16')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dashboard/calendar')->where('calendar.from', '2030-01-14')->where('calendar.to', '2030-01-20')->has('calendar.bookings', 2)
            ->where('schedule', null)); // weekly hours and time off only come with one coach
        $this->actingAs($this->admin)->get('/dashboard/calendar?date=2030-01-16&view=month&coach=puch')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('calendar.from', '2029-12-31')->where('calendar.to', '2030-02-03')->has('calendar.bookings', 2)->where('calendar.selected', 'puch')
            ->where('schedule.coach.slug', 'puch')->has('schedule.weekdays', 7)->has('schedule.timeOff'));
        $this->actingAs($this->admin)->get('/dashboard/calendar?date=2030-02-31')->assertOk();
    }

    public function test_coach_calendar_shows_only_their_own_lessons_with_contact(): void
    {
        $this->booking('A');
        $this->booking('B', coach: 'imra');
        $coach = User::factory()->create(['role' => 'coach', 'coach_id' => Coach::where('slug', 'puch')->value('id')]);

        $this->actingAs($coach)->get('/dashboard/calendar?date=2030-01-15&coach=imra')->assertRedirect('/dashboard/coaches/puch/schedule?date=2030-01-15');
        $this->get('/dashboard/coaches/puch/schedule?date=2030-01-15&coach=imra')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('calendar.bookings', 1)->where('calendar.bookings.0.ref', 'A')->where('calendar.bookings.0.contact', '012345678')
            ->missing('calendar.bookings.0.handledBy')->has('calendar.coaches', 1));

        $unlinked = User::factory()->create(['role' => 'coach']);
        $this->actingAs($unlinked)->get('/dashboard/calendar?date=2030-01-15')->assertInertia(fn (AssertableInertia $page) => $page->has('calendar.bookings', 0)->where('schedule', null));
    }
}
