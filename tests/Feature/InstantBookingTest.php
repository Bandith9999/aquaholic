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
use PHPUnit\Framework\Attributes\TestWith;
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

    /** @param  array<string, mixed>  $changes */
    private function bookAndPay(array $changes = []): void
    {
        $this->book($changes)->assertCreated();
        $this->payFor(Booking::where('status', 'unpaid')->sole());
    }

    public function test_a_free_time_waits_for_the_payment(): void
    {
        $puch = Coach::firstWhere('slug', 'puch');

        $this->book()->assertCreated()->assertJson(['ref' => 'AQ-300115-001', 'coach' => $puch->name, 'payment' => ['amount' => 30, 'isTaken' => false]]);

        $booking = Booking::sole();
        $this->assertSame(['unpaid', $puch->id, '30.00'], [$booking->status, $booking->coach_id, $booking->price]);
        $this->payFor($booking);
        $this->assertSame('confirmed', $booking->refresh()->status);
    }

    public function test_a_taken_time_is_refused_and_saves_nothing(): void
    {
        $this->bookAndPay();

        $this->book(['start' => '16:30'])->assertConflict();
        $this->book(['for_me' => true, 'swimmer_name' => null])->assertConflict();
        $this->assertSame(1, Booking::count());
        $this->assertSame(0, Customer::has('swimmers')->count());

        $this->book(['start' => '17:00'])->assertCreated(); // straight after it
    }

    public function test_a_cancelled_or_unconfirmed_lesson_does_not_hold_the_time(): void
    {
        $this->bookAndPay();
        Booking::sole()->update(['status' => 'cancelled']);
        $this->bookAndPay();
        Booking::where('status', 'confirmed')->sole()->update(['status' => 'pending']);

        $this->book()->assertCreated();
    }

    public function test_booking_with_the_phone_number_keeps_the_telegram_name(): void
    {
        $withPhone = Customer::factory()->create(['phone' => '012345678', 'contact' => '@dara']);
        $this->actingAs($withPhone, 'customer');
        $this->get('/book')->assertInertia(fn (AssertableInertia $page) => $page->where('account.customer.phone', '012345678')->where('account.customer.contact', '@dara'));
        $this->postJson('/bookings', ['ref' => 'AQ-300115-ABC', 'lesson_type' => 'private', 'length' => 60, 'date' => '2030-01-15', 'start' => '16:00',
            'coach' => 'puch', 'name' => 'Dara', 'swimmer_name' => 'Nita', 'contact' => '012345678'])->assertCreated();

        $this->assertSame('012345678', Booking::sole()->contact);
        $this->assertSame('@dara', $withPhone->refresh()->contact);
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

    /** One parent books and pays the whole lesson. */
    #[TestWith(['sibling'])]
    #[TestWith(['small-group'])]
    #[TestWith(['group'])]
    public function test_nobody_can_join_a_lesson_that_is_booked(string $type): void
    {
        $this->bookAndPay(['lesson_type' => $type]);

        $this->book(['lesson_type' => $type])->assertConflict();
        $this->book(['lesson_type' => $type, 'length' => 30])->assertConflict();
        $this->book()->assertConflict();
        $this->get('/book')->assertInertia(fn (AssertableInertia $page) => $page->has('booking.bookings', 1)
            ->where('booking.bookings.0', ['date' => '2030-01-15', 'start' => '16:00', 'length' => 60, 'coach' => 'puch']));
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
