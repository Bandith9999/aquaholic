<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\CoachPayment;
use App\Models\LessonType;
use App\Models\User;
use App\Support\CoachPay;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CoachPayTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $puch;

    private Coach $coach;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(SiteSeeder::class);
        $this->travelTo('2030-01-15 12:00:00');
        $this->coach = Coach::where('slug', 'puch')->sole();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->puch = User::factory()->create(['role' => 'coach', 'coach_id' => $this->coach->id]);
    }

    private function lesson(string $ref, array $data = []): Booking
    {
        return Booking::create([
            'ref' => $ref, 'lesson_type_id' => LessonType::value('id'), 'coach_id' => $this->coach->id, 'date' => '2030-01-10', 'start_time' => '16:00',
            'length' => 30, 'status' => 'confirmed', 'customer_name' => 'Swimmer '.$ref, 'contact' => '012345678', ...$data,
        ]);
    }

    /** The lessons in these tests are 30 minutes long unless they say otherwise. */
    private function setRate(float $half, ?float $hour = null): void
    {
        $this->actingAs($this->admin)->put('/dashboard/pay/puch/rate', ['rates' => [30 => $half, 60 => $hour]])->assertSessionHasNoErrors();
    }

    private function balance(): float
    {
        return CoachPay::balance($this->coach);
    }

    public function test_a_done_lesson_adds_the_rate_and_keeps_it_when_the_rate_changes(): void
    {
        $this->setRate(8);
        [$first, $second] = [$this->lesson('A'), $this->lesson('B', ['date' => '2030-01-11', 'length' => 60])];
        $this->assertSame(0.0, $this->balance());

        $this->actingAs($this->puch)->post("/dashboard/bookings/{$first->id}/report", ['note' => ''])->assertSessionHasNoErrors();
        $this->assertSame(8.0, $this->balance());
        $this->travelTo('2030-01-16 12:00:00');
        $this->setRate(9, 14.5);
        $this->assertSame(8.0, $this->balance());
        $this->post("/dashboard/bookings/{$second->id}/report", ['note' => ''])->assertSessionHasNoErrors();
        $this->assertSame(22.5, $this->balance()); // the hour has its own rate

        // not done after all, and given to another coach
        $this->put("/dashboard/bookings/{$first->id}", ['status' => 'confirmed', 'coach' => 'imra'])->assertSessionHasNoErrors();
        $this->assertSame(14.5, $this->balance());
    }

    public function test_each_session_gets_the_rate_of_its_own_day(): void
    {
        $this->setRate(8);
        $this->travelTo('2030-01-20 12:00:00');
        $this->setRate(8); // nothing changed, so nothing new in the history
        $this->setRate(9);
        $this->setRate(10); // corrected the same day
        $this->travelTo('2030-01-25 12:00:00');
        $pay = fn (Booking $lesson) => Booking::find($lesson->id)->coach_pay;

        $before = $this->lesson('A', ['date' => '2030-01-19', 'status' => 'done']); // marked as done late
        $this->assertSame('8.00', $pay($before));
        $this->assertSame('10.00', $pay($this->lesson('B', ['date' => '2030-01-20', 'status' => 'done'])));
        $this->assertSame('10.00', $pay($this->lesson('C', ['date' => '2030-01-21', 'status' => 'done'])));

        // reopened and done again: still the rate of its day
        Booking::find($before->id)->update(['status' => 'confirmed']);
        Booking::find($before->id)->update(['status' => 'done']);
        $this->assertSame('8.00', $pay($before));
        $this->get('/dashboard/pay/puch')->assertInertia(fn (AssertableInertia $page) => $page->has('rateHistory', 2)
            ->where('rateHistory.0', ['from' => '2030-01-20', 'rates' => [['minutes' => 30, 'amount' => 10]]])->where('rateHistory.1.from', '2030-01-15'));
    }

    public function test_swimmers_in_one_group_session_are_paid_once(): void
    {
        $this->setRate(10);
        [$first] = [$this->lesson('A', ['status' => 'done']), $this->lesson('B', ['status' => 'done']), $this->lesson('C', ['status' => 'done', 'start_time' => '17:00'])];
        $this->assertSame(20.0, $this->balance());

        Booking::find($first->id)->update(['status' => 'confirmed']);
        $this->assertSame(20.0, $this->balance()); // B still swam at that time
        Booking::where('ref', 'B')->sole()->update(['status' => 'confirmed']);
        $this->assertSame(10.0, $this->balance());
    }

    public function test_lessons_done_before_there_was_a_rate_get_it_when_it_is_set(): void
    {
        $this->lesson('A', ['status' => 'done']);
        $this->lesson('B', ['status' => 'done', 'length' => 60]);
        $this->actingAs($this->admin)->get('/dashboard/pay')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('coaches', fn ($coaches) => $coaches->firstWhere('slug', 'puch')['withoutRate'] === 2
                && array_column($coaches->firstWhere('slug', 'puch')['rates'], 'amount', 'minutes') === [30 => null, 45 => null, 60 => null]));

        $this->setRate(9.5);
        $this->assertSame([9.5, 1], [$this->balance(), CoachPay::totals([$this->coach->id])[$this->coach->id]['withoutRate']]);
        $this->setRate(20, 12);
        $this->assertSame(21.5, $this->balance());
        $this->put('/dashboard/pay/puch/rate', ['rates' => [35 => 5]])->assertSessionHasErrors('rates');
        $this->put('/dashboard/pay/puch/rate', ['rates' => [30 => -5]])->assertSessionHasErrors('rates.30');
    }

    public function test_admin_pays_with_a_receipt_and_only_that_coach_can_see_it(): void
    {
        $this->setRate(10);
        $this->lesson('A', ['status' => 'done']);
        $this->lesson('B', ['status' => 'done', 'date' => '2030-01-11']);
        $pay = fn (array $data) => $this->actingAs($this->admin)->post('/dashboard/pay/puch', ['paid_on' => '2030-01-15', ...$data]);

        $pay(['amount' => 21])->assertSessionHasErrors(['amount' => 'The balance is $20.00.']);
        $pay(['amount' => 5, 'paid_on' => '2030-02-01'])->assertSessionHasErrors('paid_on');
        $pay(['amount' => 5, 'receipt' => UploadedFile::fake()->create('page.html', 5, 'text/html')])->assertSessionHasErrors('receipt');
        $pay(['amount' => 5])->assertSessionHasNoErrors();
        $pay(['amount' => 15, 'reference' => 'ABA 123', 'receipt' => UploadedFile::fake()->image('slip.jpg')])->assertSessionHasNoErrors();
        $pay(['amount' => 15])->assertSessionHasErrors(['amount' => 'There is nothing to pay now.']);
        $this->assertSame(0.0, $this->balance());
        $this->assertSame(['Payment received', 'Payment received'], $this->puch->notifications()->get()->pluck('data.title')->all());

        $receipt = '/dashboard/pay/puch/'.CoachPayment::where('reference', 'ABA 123')->value('id').'/receipt';
        $this->actingAs($this->puch)->get($receipt)->assertOk();
        $this->get('/dashboard/pay/puch')->assertInertia(fn (AssertableInertia $page) => $page->component('dashboard/coach-pay')
            ->where('coach.balance', 0)->where('coach.paid', 20)->where('earnedThisMonth', 20)->has('payments', 2)->has('lessons.data', 2)
            ->where('payments', fn ($payments) => $payments->pluck('receipt')->filter()->values()->all() === [$receipt]));

        $imra = User::factory()->create(['role' => 'coach', 'coach_id' => Coach::where('slug', 'imra')->value('id')]);
        $this->actingAs($imra)->get($receipt)->assertForbidden();
        $this->get('/dashboard/pay/puch')->assertForbidden();
        $this->actingAs($this->admin)->get(str_replace('puch', 'imra', $receipt))->assertNotFound();
    }

    public function test_coaches_cannot_set_rates_pay_or_cancel(): void
    {
        $payment = CoachPayment::factory()->for($this->coach)->create();

        $this->actingAs($this->puch)->get('/dashboard/pay')->assertForbidden();
        $this->put('/dashboard/pay/puch/rate', ['rates' => [30 => 99]])->assertForbidden();
        $this->post('/dashboard/pay/puch', ['amount' => 1, 'paid_on' => '2030-01-15'])->assertForbidden();
        $this->put("/dashboard/pay/puch/{$payment->id}/cancel")->assertForbidden();
        $this->post('/logout');
        $this->get('/dashboard/pay/puch')->assertRedirect('/login');
    }

    public function test_a_coachs_pay_is_confidential(): void
    {
        $imra = Coach::where('slug', 'imra')->sole();
        $this->actingAs($this->admin)->put('/dashboard/pay/imra/rate', ['rates' => [30 => 4321.77]])->assertSessionHasNoErrors();
        $this->lesson('A', ['coach_id' => $imra->id, 'status' => 'done']);
        $this->lesson('B', ['status' => 'done']);
        $this->post('/dashboard/pay/imra', ['amount' => 1234.56, 'paid_on' => '2030-01-15'])->assertSessionHasNoErrors();
        $this->assertSame([], $this->puch->notifications()->get()->all());

        $this->actingAs($this->puch);
        foreach (['/dashboard/pay', '/dashboard/pay/imra', '/dashboard/coaches/imra/schedule', '/dashboard/coaches/imra/profile'] as $url) {
            $this->get($url)->assertForbidden();
        }
        // nor hidden in the data of the pages this coach or a visitor can open
        foreach (['/dashboard', '/dashboard?show=month', '/dashboard/coaches/puch/schedule?date=2030-01-10', '/dashboard/coaches/puch/profile', '/dashboard/pay/puch',
            '/', '/coaches', '/book', '/pricing'] as $url) {
            $page = $this->get($url)->assertOk();
            foreach (['4321', '3087.21', '1234.56', 'amounts', 'coach_pay'] as $secret) {
                $page->assertDontSee($secret);
            }
        }
    }

    public function test_a_cancelled_payment_goes_back_to_the_balance_and_stays_in_the_list(): void
    {
        $this->setRate(10);
        $this->lesson('A', ['status' => 'done']);
        $payment = CoachPayment::factory()->for($this->coach)->create(['amount' => 10]);
        $this->assertSame(0.0, $this->balance());

        $this->put("/dashboard/pay/puch/{$payment->id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame(10.0, $this->balance());
        $this->get('/dashboard/pay/puch')->assertInertia(fn (AssertableInertia $page) => $page->has('payments', 1)->where('payments.0.isCancelled', true));
    }

    public function test_a_coach_with_pay_records_cannot_be_removed_and_rates_stay_off_the_website(): void
    {
        $this->setRate(77);
        $this->lesson('A', ['status' => 'done']);

        $this->delete('/dashboard/coaches/puch')->assertSessionHasErrors('coach');
        $this->assertModelExists($this->coach);
        $this->delete('/dashboard/coaches/imra')->assertSessionHasNoErrors();
        $this->get('/coaches')->assertOk()->assertDontSee('amounts');
    }
}
