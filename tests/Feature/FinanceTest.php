<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\CoachPayment;
use App\Models\LessonType;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Coach $puch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        $this->travelTo('2030-03-15 12:00:00');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->puch = Coach::where('slug', 'puch')->sole();
        $this->puch->rates()->create(['starts_on' => '2029-01-01', 'amounts' => [30 => 6, 60 => 10]]);
        LessonType::where('slug', 'private')->sole()->update(['prices' => [30 => 20, 45 => 25, 60 => 30]]);
        LessonType::where('slug', 'group')->sole()->update(['prices' => [30 => 10, 45 => 12, 60 => 14]]);
    }

    private function lesson(string $ref, array $data = [], string $type = 'private'): Booking
    {
        return Booking::create([
            'ref' => $ref, 'lesson_type_id' => LessonType::where('slug', $type)->value('id'), 'coach_id' => $this->puch->id, 'date' => '2030-03-10',
            'start_time' => '16:00', 'length' => 30, 'status' => 'done', 'customer_name' => $ref, 'contact' => '012345678', ...$data,
        ]);
    }

    public function test_a_month_shows_earnings_coach_pay_and_what_the_club_keeps(): void
    {
        $this->lesson('PRIVATE');
        $this->lesson('GROUP 1', ['start_time' => '17:00', 'length' => 60], 'group');
        $this->lesson('GROUP 2', ['start_time' => '17:00', 'length' => 60], 'group');
        $this->lesson('NOT DONE', ['status' => 'confirmed', 'start_time' => '09:00']);
        $this->lesson('LAST MONTH', ['date' => '2030-02-28']);
        $this->lesson('LAST YEAR', ['date' => '2029-12-31']);
        CoachPayment::factory()->for($this->puch)->create(['amount' => 5, 'paid_on' => '2030-03-01']);
        CoachPayment::factory()->for($this->puch)->create(['amount' => 6, 'paid_on' => '2030-02-01']);
        CoachPayment::factory()->for($this->puch)->create(['amount' => 9, 'paid_on' => '2030-03-01', 'cancelled_at' => now()]);

        // $20 private + the group lesson once, at $14 x 5 swimmers; the coach gets $6 + $10 once for the group
        $this->actingAs($this->admin)->get('/dashboard/finance')->assertInertia(fn (AssertableInertia $page) => $page->component('dashboard/finance')
            ->where('totals', ['sessions' => 2, 'earned' => 90, 'coachPay' => 16, 'transport' => 0, 'kept' => 74, 'withoutPrice' => 0, 'withoutRate' => 0, 'paidOut' => 5, 'toPay' => 17])
            ->has('coaches', 1)->where('coaches.0.coach.slug', 'puch')->has('lessonTypes', 2)
            ->where('periods', fn ($rows) => $rows->pluck('earned', 'period')->all() === ['2030-03' => 90, '2030-02' => 20]));
        $this->get('/dashboard/finance?month=2030-02')->assertInertia(fn (AssertableInertia $page) => $page->where('totals.earned', 20)->where('totals.paidOut', 6));
        $this->get('/dashboard/finance?view=year')->assertInertia(fn (AssertableInertia $page) => $page->where('totals.earned', 110)->where('totals.kept', 88));
        $this->get('/dashboard/finance?view=all')->assertInertia(fn (AssertableInertia $page) => $page->where('totals.earned', 130)->where('totals.paidOut', 11)
            ->where('periods', fn ($rows) => $rows->pluck('period')->all() === ['2030', '2029']));
        $this->get('/dashboard/finance?month=2030-13')->assertOk();
    }

    public function test_new_prices_do_not_change_past_earnings(): void
    {
        $old = $this->lesson('OLD');
        LessonType::where('slug', 'private')->sole()->update(['prices' => [30 => 50]]);
        $this->lesson('NEW', ['start_time' => '10:00']);
        $this->lesson('NO PRICE OR RATE', ['start_time' => '12:00', 'length' => 45]);

        $this->actingAs($this->admin)->get('/dashboard/finance')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('totals.earned', 70)->where('totals.withoutPrice', 1)->where('totals.withoutRate', 1));

        Booking::find($old->id)->update(['status' => 'confirmed']);
        $this->get('/dashboard/finance')->assertInertia(fn (AssertableInertia $page) => $page->where('totals.earned', 50));
    }

    public function test_a_lesson_earns_the_full_total_of_its_swimmers(): void
    {
        LessonType::where('slug', 'sibling')->sole()->update(['prices' => [30 => 15]]);

        $this->assertEquals(20, $this->lesson('ONE SWIMMER')->fresh()->price);
        $this->assertEquals(30, $this->lesson('TWO SWIMMERS', ['start_time' => '09:00'], 'sibling')->fresh()->price);
        $this->assertNull($this->lesson('NO PRICE', ['start_time' => '10:00', 'length' => 60], 'sibling')->fresh()->price);
    }

    public function test_only_admins_see_the_finances(): void
    {
        $this->get('/dashboard/finance')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => 'coach', 'coach_id' => $this->puch->id]))->get('/dashboard/finance')->assertForbidden();
    }
}
