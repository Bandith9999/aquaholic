<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\LessonType;
use App\Models\User;
use App\Support\CoachPay;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TransportFeeTest extends TestCase
{
    use RefreshDatabase;

    private const PAGE = '/dashboard/bookings/transport';

    private User $admin;

    private Coach $puch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        $this->travelTo('2030-03-13 12:00:00'); // a Wednesday
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->puch = Coach::where('slug', 'puch')->sole();
        $this->puch->rates()->create(['starts_on' => '2029-01-01', 'amounts' => [30 => 6]]);
        LessonType::where('slug', 'private')->sole()->update(['prices' => [30 => 20]]);
    }

    private function lesson(string $ref, array $data = []): Booking
    {
        return Booking::create([
            'ref' => $ref, 'lesson_type_id' => LessonType::where('slug', 'private')->value('id'), 'coach_id' => $this->puch->id, 'date' => '2030-03-12',
            'start_time' => '16:00', 'length' => 30, 'status' => 'done', 'customer_name' => $ref, 'contact' => '012345678', ...$data,
        ]);
    }

    private function setFee(Booking $lesson, mixed $fee): void
    {
        $this->actingAs($this->admin)->put("/dashboard/bookings/{$lesson->id}/transport", ['fee' => $fee])->assertSessionHasNoErrors();
    }

    private function balance(): float
    {
        return CoachPay::balance($this->puch);
    }

    /** @return list<string> */
    private function shown(string $query = ''): array
    {
        return array_column($this->actingAs($this->admin)->get(self::PAGE.$query)->assertOk()->inertiaProps('lessons.data'), 'swimmer');
    }

    public function test_finished_lessons_wait_for_a_fee_and_then_move_to_fee_done(): void
    {
        $this->lesson('OLD', ['date' => '2029-06-01']);
        $first = $this->lesson('FIRST', ['location' => 'Sofitel']);
        $second = $this->lesson('SECOND', ['start_time' => '17:00']);
        foreach (['confirmed', 'cancelled', 'unpaid', 'pending'] as $status) {
            $this->lesson($status, ['status' => $status]);
        }

        $this->assertSame(['SECOND', 'FIRST', 'OLD'], $this->shown());
        $this->assertSame([], $this->shown('?show=done'));

        $this->setFee($first, 2);
        $this->setFee($second, 0); // no fee is also done
        $this->assertSame(['OLD'], $this->shown());
        $this->assertSame(['SECOND', 'FIRST'], $this->shown('?show=done'));
        $this->get(self::PAGE.'?show=done')->assertInertia(fn (AssertableInertia $page) => $page->component('dashboard/transport')
            ->where('waiting', 1)->where('lessons.data.0.fee', 0)->where('lessons.data.1.fee', 2)->where('lessons.data.1.location', 'Sofitel'));
        $this->get(self::PAGE.'?page=2')->assertRedirect(url(self::PAGE).'?page=1');
    }

    public function test_the_fee_goes_to_the_coachs_balance(): void
    {
        $lesson = $this->lesson('A');
        $this->assertSame(6.0, $this->balance()); // the pay of the lesson
        $this->setFee($lesson, 2);
        $this->assertSame(8.0, $this->balance());
        $this->setFee($lesson, 1); // changed, not added again
        $this->assertSame(7.0, $this->balance());
        $this->setFee($lesson, 0);
        $this->assertSame(6.0, $this->balance());

        $this->setFee($lesson, 2);
        $lesson->fresh()->update(['status' => 'confirmed']); // not finished after all
        $this->assertSame(0.0, $this->balance());
        $this->put("/dashboard/bookings/{$lesson->id}/transport", ['fee' => 1])->assertSessionHasErrors('fee');
        $lesson->fresh()->update(['status' => 'done']);
        $this->post('/dashboard/pay/puch', ['amount' => 8, 'paid_on' => '2030-03-13'])->assertSessionHasNoErrors();
        $this->assertSame(0.0, $this->balance());
    }

    public function test_only_the_offered_fees_can_be_chosen(): void
    {
        $lesson = $this->lesson('A');
        foreach ([3, -1, 1.5, '', null] as $fee) {
            $this->actingAs($this->admin)->put("/dashboard/bookings/{$lesson->id}/transport", ['fee' => $fee])->assertSessionHasErrors('fee');
        }
        $this->assertNull($lesson->fresh()->transport_fee);
    }

    public function test_the_coach_sees_the_fee_in_their_pay_and_the_report_counts_it_as_a_cost(): void
    {
        $this->setFee($this->lesson('WITH FEE'), 2);
        $this->lesson('NOT CHOSEN YET', ['start_time' => '15:00']);

        $this->get('/dashboard/finance')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('totals', ['sessions' => 2, 'earned' => 40, 'coachPay' => 12, 'transport' => 2, 'kept' => 26, 'withoutPrice' => 0, 'withoutRate' => 0, 'paidOut' => 0, 'toPay' => 14]));

        $this->actingAs(User::factory()->create(['role' => 'coach', 'coach_id' => $this->puch->id]));
        $this->get('/dashboard/pay/puch')->assertInertia(fn (AssertableInertia $page) => $page->where('coach.balance', 14)->where('coach.earned', 14)->where('earnedThisMonth', 14)
            ->where('lessons.data', fn (Collection $lessons) => $lessons->pluck('transport', 'swimmer')->all() === ['WITH FEE' => 2, 'NOT CHOSEN YET' => null]));
        $this->get(self::PAGE)->assertForbidden();
        $this->get('/dashboard/coaches/puch/schedule?date=2030-03-12')->assertOk()->assertDontSee('transport_fee');
    }
}
