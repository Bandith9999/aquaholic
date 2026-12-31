<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\LessonType;
use App\Models\User;
use App\Models\WeeklyBooking;
use App\Support\Finance;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class BookingPriceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $coach;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        $this->travelTo('2030-01-14 03:00');
        config(['inertia.ssr.enabled' => false]);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->coach = User::factory()->create(['role' => 'coach', 'coach_id' => Coach::firstWhere('slug', 'puch')->id]);
        LessonType::firstWhere('slug', 'sibling')->update(['prices' => [30 => 15, 45 => 20, 60 => 25]]);
    }

    /** Adds a sibling lesson of 45 minutes, $40 on the price list. */
    private function book(array $changes = [], ?User $by = null): Booking
    {
        $this->actingAs($by ?? $this->admin, 'web')->post('/dashboard/bookings', ['name' => 'Dara', 'contact' => '012345678', 'lesson_type' => 'sibling', 'length' => 45,
            'date' => '2030-01-15', 'start' => '16:00', 'coach' => 'puch', ...$changes])->assertSessionHasNoErrors();

        return Booking::orderBy('id')->firstOrFail();
    }

    private function changePrice(Booking $booking, mixed $price): void
    {
        $this->actingAs($this->admin, 'web')->put("/dashboard/bookings/{$booking->id}/price", ['price' => $price])->assertSessionHasNoErrors();
    }

    private function earned(): float
    {
        return Finance::totals(Finance::lessons())['earned'];
    }

    public function test_the_form_gets_the_total_price_of_each_lesson_and_length(): void
    {
        $this->actingAs($this->admin, 'web')->get('/dashboard/bookings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('lessonTypes', fn ($types) => collect(collect($types)->firstWhere('slug', 'sibling')['totals'])->map(fn ($total) => (int) $total)->all() === [30 => 30, 45 => 40, 60 => 50]));
    }

    public function test_an_admins_price_becomes_the_income(): void
    {
        $lesson = $this->book(['price' => '32.50']);
        $this->assertSame('32.50', $lesson->price);

        $lesson->update(['status' => 'done']);
        $this->assertSame(32.5, $this->earned());
    }

    public function test_an_unchanged_price_follows_the_price_list(): void
    {
        $lesson = $this->book(['price' => 40]);
        $this->assertNull($lesson->price);

        $lesson->update(['status' => 'done']);
        $this->assertSame(40.0, $this->earned());
    }

    public function test_a_coach_can_not_choose_a_price(): void
    {
        $lesson = $this->book(['price' => 1], $this->coach);
        $this->assertNull($lesson->price);

        $this->put("/dashboard/bookings/{$lesson->id}/price", ['price' => 1])->assertForbidden();
        $this->assertNull($lesson->refresh()->price);
    }

    public function test_an_admin_changes_the_price_in_the_details_also_after_the_lesson(): void
    {
        $lesson = $this->book();
        $this->changePrice($lesson, 35);
        $lesson->refresh()->update(['status' => 'done']);
        $this->assertSame(35.0, $this->earned());

        $this->changePrice($lesson, 20);
        $this->assertSame(20.0, $this->earned());
        $this->changePrice($lesson, 0); // a free lesson
        $this->assertSame(0.0, $this->earned());
    }

    public function test_wrong_prices_are_refused(): void
    {
        $lesson = $this->book();
        foreach (['', 'abc', -1, 10001, 12.345] as $price) {
            $this->put("/dashboard/bookings/{$lesson->id}/price", ['price' => $price])->assertSessionHasErrors('price');
        }
        $lesson->update(['status' => 'cancelled']);
        $this->put("/dashboard/bookings/{$lesson->id}/price", ['price' => 10])->assertSessionHasErrors('price');
        $this->assertNull($lesson->refresh()->price);
    }

    public function test_all_weekly_lessons_get_the_changed_price(): void
    {
        $first = $this->book(['price' => 35, 'weekly' => true]);
        $prices = fn () => Booking::whereKeyNot($first->id)->pluck('price')->unique()->values()->all();
        $this->assertSame(['35.00'], $prices());
        $first->update(['status' => 'done']);
        $last = Booking::latest('id')->firstOrFail();
        $last->update(['status' => 'cancelled']);

        // changed in one in the middle: also the ones before and after it, but not the finished one
        $this->changePrice(Booking::orderBy('date')->skip(3)->firstOrFail(), 28);
        $this->assertSame(['28.00'], $prices());
        $this->assertSame('35.00', $first->refresh()->price);

        $this->travel(1)->weeks();
        [$added] = WeeklyBooking::firstOrFail()->bookAhead();
        $this->assertSame(['28.00'], $added->map(fn (Booking $lesson) => $lesson->refresh()->price)->all());
    }

    public function test_weekly_lessons_keep_the_price_they_were_booked_for_when_the_price_list_changes(): void
    {
        $this->book(['weekly' => true], $this->coach);
        LessonType::firstWhere('slug', 'sibling')->update(['prices' => [30 => 15, 45 => 30, 60 => 25]]);

        $this->travel(1)->weeks();
        [$added] = WeeklyBooking::firstOrFail()->bookAhead();
        $this->assertCount(1, $added);
        $this->assertSame(['40.00'], Booking::pluck('price')->unique()->values()->all());
    }

    public function test_weekly_lessons_from_before_get_a_fixed_price_at_night(): void
    {
        $this->book(['weekly' => true]);
        Booking::query()->update(['price' => null]);

        $this->artisan('lessons:repeat')->assertSuccessful();
        $this->assertSame(['40.00'], Booking::pluck('price')->unique()->values()->all());
    }

    public function test_swimmers_in_one_group_lesson_get_the_same_new_price(): void
    {
        $lesson = $this->book();
        $other = $lesson->replicate()->fill(['ref' => 'B']);
        $other->save();
        Booking::query()->update(['status' => 'done', 'price' => 40]);

        $this->changePrice($lesson, 30);
        $this->assertSame(30.0, $this->earned());
    }

    public function test_the_price_a_parent_is_paying_stays(): void
    {
        $lesson = $this->book();
        $lesson->forceFill(['status' => 'unpaid', 'price' => 40])->save();

        $this->put("/dashboard/bookings/{$lesson->id}/price", ['price' => 25])->assertSessionHasErrors('price');
    }
}
