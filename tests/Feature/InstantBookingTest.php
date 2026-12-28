<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\Customer;
use App\Models\LessonType;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Seeded hours on Tuesday 2030-01-15: Puch 16:00 to 19:00, Somavattey 15:00 to 18:00, nobody else. */
class InstantBookingTest extends TestCase
{
    use RefreshDatabase;

    private int $sent = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        $this->travelTo('2030-01-10 00:00:00'); // 07:00 in Phnom Penh
    }

    /** @param  array<string, mixed>  $changes */
    private function book(array $changes = []): TestResponse
    {
        return $this->sendAsUser('/bookings', ['ref' => sprintf('AQ-300115-%03d', ++$this->sent), 'lesson_type' => 'private', 'length' => 60, 'date' => '2030-01-15',
            'start' => '16:00', 'coach' => 'puch', 'name' => 'Dara', 'swimmer_name' => 'Nita', 'contact' => '012345678', ...$changes]);
    }

    public function test_a_free_time_is_confirmed_at_once(): void
    {
        $puch = Coach::firstWhere('slug', 'puch');

        $this->book()->assertCreated()->assertExactJson(['coach' => $puch->name]);

        $booking = Booking::sole();
        $this->assertSame(['confirmed', $puch->id], [$booking->status, $booking->coach_id]);
    }

    public function test_a_taken_time_is_refused_and_saves_nothing(): void
    {
        $this->book()->assertCreated();

        $this->book(['start' => '16:30'])->assertConflict();
        $this->book(['for_me' => true, 'swimmer_name' => null])->assertConflict();
        $this->assertSame(1, Booking::count());
        $this->assertSame(0, Customer::has('swimmers')->count());

        $this->book(['start' => '17:00'])->assertCreated(); // straight after it
    }

    public function test_a_cancelled_or_unconfirmed_lesson_does_not_hold_the_time(): void
    {
        $this->book()->assertCreated();
        Booking::sole()->update(['status' => 'cancelled']);
        $this->book()->assertCreated();
        Booking::where('status', 'confirmed')->sole()->update(['status' => 'pending']);

        $this->book()->assertCreated();
    }

    /** @param  array<string, mixed>  $changes */
    #[DataProvider('closedTimes')]
    public function test_times_that_are_not_open_are_refused(array $changes): void
    {
        $this->book($changes)->assertConflict();
        $this->assertSame(0, Booking::count());
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function closedTimes(): array
    {
        return [
            'before the hours' => [['start' => '15:30']],
            'ends after the hours' => [['start' => '18:30']],
            'a day without hours' => [['date' => '2030-01-14']],
            'nobody works then' => [['start' => '09:00']],
            'less than 12 hours away' => [['date' => '2030-01-10', 'start' => '18:00']],
            'more than 42 days away' => [['date' => '2030-02-26']],
        ];
    }

    public function test_time_off_and_disabled_coaches_are_refused(): void
    {
        $puch = Coach::firstWhere('slug', 'puch');
        $off = $puch->timeOffs()->create(['date' => '2030-01-15', 'start_time' => '16:30', 'end_time' => '17:30']);
        $this->book()->assertConflict();
        $this->book(['start' => '17:30'])->assertCreated();

        $off->update(['start_time' => null, 'end_time' => null]);
        $this->book()->assertConflict();

        $off->delete();
        $puch->update(['is_active' => false]);
        $this->book()->assertConflict();
    }

    public function test_a_parent_must_choose_the_coach(): void
    {
        $this->book(['coach' => null])->assertJsonValidationErrors('coach');
        $this->assertSame(0, Booking::count());

        $this->book()->assertCreated();
        $this->book(['coach' => 'somavattey'])->assertCreated(); // the same time with another coach
    }

    public function test_a_group_lesson_can_be_joined_until_it_is_full(): void
    {
        $group = ['lesson_type' => 'small-group'];
        $this->book($group)->assertCreated();

        $this->book()->assertConflict(); // a private lesson can't go on top of it
        $this->book([...$group, 'length' => 30])->assertConflict();
        $this->book($group)->assertCreated();
        $this->book($group)->assertCreated();
        $this->book($group)->assertConflict(); // 1:3 is full

        $this->assertSame([Coach::firstWhere('slug', 'puch')->id], Booking::distinct()->pluck('coach_id')->all());
        $this->get('/book')->assertInertia(fn (AssertableInertia $page) => $page->has('booking.bookings', 3)
            ->where('booking.bookings.0', ['date' => '2030-01-15', 'start' => '16:00', 'length' => 60, 'coach' => 'puch', 'lesson' => 'small-group'])
            ->where('booking.lessons', fn ($lessons) => collect($lessons)->pluck('sharedBy', 'id')->all() === ['private' => 0, 'sibling' => 0, 'small-group' => 3, 'group' => 5]));
    }

    public function test_a_sibling_lesson_is_not_shared_with_another_family(): void
    {
        $this->book(['lesson_type' => 'sibling'])->assertCreated();

        $this->book(['lesson_type' => 'sibling'])->assertConflict();
    }

    public function test_requests_from_before_are_confirmed_first_come_first_served(): void
    {
        [$puch, $somavattey] = [Coach::firstWhere('slug', 'puch')->id, Coach::firstWhere('slug', 'somavattey')->id];
        $old = fn (string $ref, ?int $coach) => Booking::create(['ref' => $ref, 'lesson_type_id' => LessonType::firstWhere('slug', 'private')->id, 'coach_id' => $coach,
            'date' => '2030-01-15', 'start_time' => '16:00', 'length' => 60, 'status' => 'pending', 'customer_name' => 'Dara', 'contact' => '012345678']);
        [$first, $same, $any, $noneLeft] = [$old('A', $puch), $old('B', $puch), $old('C', null), $old('D', null)];

        (require collect(glob(database_path('migrations/*_confirm_waiting_bookings.php')))->sole())->up();

        $this->assertSame([['confirmed', $puch], ['pending', $puch], ['confirmed', $somavattey], ['pending', null]],
            array_map(fn (Booking $b) => [$b->refresh()->status, $b->coach_id], [$first, $same, $any, $noneLeft]));
    }
}
