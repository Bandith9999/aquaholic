<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\Customer;
use App\Models\LessonType;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** A parent pays a $30 lesson with Puch on Tuesday 2030-01-15 at 16:00 and sends the receipt. */
class BookingPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Customer $parent;

    private User $admin;

    private User $coach;

    private int $pictures = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        $this->travelTo('2030-01-10 00:00:00'); // 07:00 in Phnom Penh
        Storage::fake('local');
        Http::preventStrayRequests();
        config(['services.anthropic.key' => 'test-key', 'inertia.ssr.enabled' => false]);
        $this->parent = Customer::factory()->create();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->coach = User::factory()->create(['role' => 'coach', 'coach_id' => Coach::firstWhere('slug', 'puch')->id]);
    }

    /** @param  array<string, mixed>  $changes */
    private function unpaid(array $changes = []): Booking
    {
        return Booking::forceCreate(['ref' => 'AQ-'.fake()->unique()->numerify('######'), 'lesson_type_id' => LessonType::firstWhere('slug', 'private')->id,
            'coach_id' => $this->coach->coach_id, 'customer_id' => $this->parent->id, 'date' => '2030-01-15', 'start_time' => '16:00', 'length' => 60,
            'status' => 'unpaid', 'price' => 30, 'customer_name' => 'Dara', 'contact' => '012345678', ...$changes]);
    }

    /** What the AI reads on the next pictures. @param  array<string, mixed>  $changes */
    private function aiReads(array $changes = []): void
    {
        $reading = ['is_receipt' => true, 'is_completed' => true, 'amount' => 30, 'currency' => 'USD', 'receiver_name' => 'OWN MANITH', 'receiver_account' => '003 481 801',
            'transaction_numbers' => ['100200300400', 'ab12cd34'], 'paid_at' => '2030-01-10 07:05', 'editing_signs' => [], ...$changes];
        Http::swap(new Factory);
        Http::fake(['api.anthropic.com/*' => Http::response(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => json_encode($reading)]]])]);
    }

    private function picture(): UploadedFile
    {
        return UploadedFile::fake()->image('receipt.png', 400, 600 + ++$this->pictures); // another size is another picture
    }

    private function send(Booking $booking, ?UploadedFile $picture = null, ?Customer $by = null): TestResponse
    {
        return $this->actingAs($by ?? $this->parent, 'customer')->post("/bookings/{$booking->ref}/receipt", ['receipt' => $picture ?? $this->picture()], ['Accept' => 'application/json']);
    }

    /** @return list<string> */
    private function titles(User $user): array
    {
        return $user->notifications()->get()->pluck('data.title')->all();
    }

    public function test_a_good_receipt_confirms_the_lesson_and_tells_the_coach_and_admins(): void
    {
        $this->aiReads();
        $booking = $this->unpaid();

        $this->send($booking)->assertOk()->assertExactJson(['status' => 'approved', 'reason' => null, 'isConfirmed' => true]);

        $this->assertSame('confirmed', $booking->refresh()->status);
        $this->assertSame('100200300400', $booking->payment->transaction_number);
        Storage::disk('local')->assertExists('payment-receipts/'.$booking->payment->receipt);
        $this->assertSame(['Paid lesson confirmed'], $this->titles($this->admin));
        $this->assertSame(['New lesson booked'], $this->titles($this->coach));
        $this->assertStringContainsString('$30.00, transaction 100200300400', json_encode($this->admin->notifications()->sole()->data));
        $this->assertStringNotContainsString('100200300400', json_encode($this->coach->notifications()->sole()->data));
        Http::assertSent(fn (Request $request) => $request->hasHeader('x-api-key', 'test-key') && $request['messages'][0]['content'][0]['type'] === 'image');
        $this->send($booking)->assertJsonValidationErrors(['receipt' => 'This lesson is already paid.']);
    }

    /** @param  array<string, mixed>  $reading */
    #[DataProvider('wrongReceipts')]
    public function test_a_wrong_receipt_goes_back_to_the_parent(array $reading, string $reason): void
    {
        $this->aiReads($reading);
        $booking = $this->unpaid();

        $this->send($booking)->assertOk()->assertJson(['status' => 'rejected', 'isConfirmed' => false])->assertJsonFragment(['reason' => $reason]);

        $this->assertSame('unpaid', $booking->refresh()->status);
        $this->assertSame([], [...$this->titles($this->admin), ...$this->titles($this->coach)]);
        $this->aiReads(); // the right one after it
        $this->send($booking)->assertJson(['status' => 'approved']);
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function wrongReceipts(): array
    {
        return [
            'not a receipt' => [['is_receipt' => false], 'We could not see a payment receipt in this picture. Please send a clear screenshot of the receipt.'],
            'not paid yet' => [['is_completed' => false], 'This payment is not completed yet. Please send the receipt after it is paid.'],
            'someone else was paid' => [['receiver_name' => 'SOK DARA', 'receiver_account' => '001 222 333'], 'This payment was sent to another account.'],
            'too little' => [['amount' => 3], 'The amount on this receipt is not the price of this lesson.'],
        ];
    }

    /** @param  array<string, mixed>  $reading */
    #[DataProvider('doubtfulReceipts')]
    public function test_a_doubtful_receipt_waits_for_an_admin(array $reading, string $reason): void
    {
        $this->aiReads($reading);
        $booking = $this->unpaid();

        $this->send($booking)->assertOk()->assertExactJson(['status' => 'review', 'reason' => null, 'isConfirmed' => false]);

        $this->assertSame('unpaid', $booking->refresh()->status);
        $this->assertStringContainsString($reason, $booking->payment->reason);
        $this->assertSame(['Payment to check: $30.00'], $this->titles($this->admin));
        $this->assertSame([], $this->titles($this->coach));
        $this->send($booking)->assertJsonValidationErrors(['receipt' => 'We are already checking your payment.']);
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function doubtfulReceipts(): array
    {
        return [
            'edited' => [['editing_signs' => ['The amount has another font.']], 'may be edited: The amount has another font.'],
            'riel' => [['currency' => 'KHR', 'amount' => 120000], 'US dollars'],
            'no receiver' => [['receiver_name' => null], 'name of the receiver'],
            'our account with another name' => [['receiver_name' => 'AQUAHOLIC'], 'name of the receiver'],
            'our name with another account' => [['receiver_account' => '009 999 999'], 'account number'],
            'no number' => [['transaction_numbers' => []], 'no transaction number'],
            'no date' => [['paid_at' => null], 'date and time'],
            'an old payment' => [['paid_at' => '2030-01-09 18:00'], 'before this lesson was booked'],
            'a future payment' => [['paid_at' => '2030-01-11 08:00'], 'in the future'],
        ];
    }

    public function test_receipts_are_checked_against_the_account_an_admin_saved(): void
    {
        PaymentSetting::create(['name' => 'AQUAHOLIC CLUB', 'account' => '001222333', 'links' => []]);
        $booking = $this->unpaid();

        $this->aiReads();
        $this->send($booking)->assertJson(['status' => 'rejected', 'reason' => 'This payment was sent to another account.']);
        $this->aiReads(['receiver_name' => 'AQUAHOLIC CLUB', 'receiver_account' => '001 222 333']);
        $this->send($booking)->assertJson(['status' => 'approved']);
    }

    public function test_a_receipt_pays_for_one_lesson_only(): void
    {
        $this->aiReads();
        $picture = $this->picture();
        $this->send($this->unpaid(), $picture)->assertJson(['status' => 'approved']);
        $second = $this->unpaid(['start_time' => '17:30']);
        $used = 'This receipt was already used. Please send the receipt of this payment.';

        $this->send($second, $picture)->assertJsonValidationErrors(['receipt' => $used]);
        $this->aiReads(['transaction_numbers' => ['AB12-CD34']]); // another picture of it, written in another way
        $this->send($second)->assertJson(['status' => 'rejected', 'reason' => $used]);

        $this->assertSame('unpaid', $second->refresh()->status);
    }

    /** @param  array<string, mixed>|null  ...$readings  one for each look, null for a refusal */
    private function looks(?array ...$readings): void
    {
        $good = ['is_receipt' => true, 'is_completed' => true, 'amount' => 30, 'currency' => 'USD', 'receiver_name' => PaymentSetting::current()->name, 'receiver_account' => PaymentSetting::current()->account,
            'transaction_numbers' => ['55'.fake()->unique()->numerify('########')], 'paid_at' => '2030-01-10 07:05', 'editing_signs' => []];
        Http::swap(new Factory);
        Http::preventStrayRequests();
        $sequence = Http::fakeSequence('api.anthropic.com/*');
        foreach ($readings as $reading) {
            $sequence->push($reading === null ? ['stop_reason' => 'refusal', 'content' => []]
                : ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => json_encode([...$good, ...$reading])]]]);
        }
    }

    /** @return list<string> */
    private function modelsAsked(): array
    {
        return Http::recorded()->map(fn (array $pair) => $pair[0]['model'])->all();
    }

    public function test_the_low_cost_model_reads_and_a_stronger_one_looks_again_when_something_is_suspicious(): void
    {
        [$haiku, $sonnet] = ['claude-haiku-5-5', 'claude-sonnet-5-6'];
        $check = function (array $looks, string $status, array $models) {
            $this->travel(2)->minutes(); // see SecurityLimitTest
            Payment::query()->delete();
            Booking::query()->delete();
            $this->looks(...$looks);
            $this->send($this->unpaid(['created_at' => '2030-01-09 23:00:00']))->assertJson(['status' => $status]);
            $this->assertSame($models, $this->modelsAsked());
        };

        $check([[]], 'approved', [$haiku]);
        $check([['is_receipt' => false]], 'rejected', [$haiku]); // no payment at all
        $check([['editing_signs' => ['The 3 is bolder.']], []], 'approved', [$haiku, $sonnet]); // the second one sees nothing wrong
        $check([['editing_signs' => ['The 3 is bolder.']], ['editing_signs' => ['The 3 is pasted.']]], 'review', [$haiku, $sonnet]);
        $check([['amount' => 80], []], 'approved', [$haiku, $sonnet]); // read wrong at first
        $check([['amount' => 3], ['amount' => 3]], 'rejected', [$haiku, $sonnet]);
        $check([['editing_signs' => ['The 3 is bolder.']], null], 'review', [$haiku, $sonnet]); // no second answer: an admin decides
        $check([null, []], 'approved', [$haiku, $sonnet]);
    }

    public function test_the_model_can_be_changed_and_haiku_is_not_asked_for_a_fallback(): void
    {
        $this->aiReads(['is_receipt' => false]);
        foreach (['claude-haiku-5-5' => false, 'claude-sonnet-5-6' => true] as $model => $hasFallback) {
            config(['services.anthropic.model' => $model]);
            $this->send($this->unpaid())->assertJson(['status' => 'rejected']);
            Http::assertSent(fn (Request $request) => $request['model'] === $model && isset($request['fallbacks']) === $hasFallback
                && $request->hasHeader('anthropic-beta') === $hasFallback);
        }
    }

    public function test_an_admin_checks_when_the_ai_gives_no_answer_or_after_many_tries(): void
    {
        config(['services.anthropic.key' => null]);
        $this->send($this->unpaid())->assertJson(['status' => 'review']);

        config(['services.anthropic.key' => 'test-key']);
        Http::fake(['api.anthropic.com/*' => Http::response(['stop_reason' => 'refusal', 'content' => []])]);
        $this->send($this->unpaid())->assertJson(['status' => 'review']);

        $this->aiReads(['is_receipt' => false]);
        $booking = $this->unpaid();
        $this->travel(2)->minutes(); // see SecurityLimitTest
        foreach (['rejected', 'rejected', 'rejected', 'review'] as $status) {
            $this->send($booking)->assertJson(['status' => $status]);
        }
        Http::assertSentCount(3);
    }

    public function test_a_paid_lesson_needs_a_coach_when_the_time_was_taken_meanwhile(): void
    {
        $this->aiReads();
        $booking = $this->unpaid();
        $this->unpaid(['status' => 'confirmed', 'start_time' => '16:30']);

        $this->actingAs($this->parent, 'customer')->get('/account')->assertInertia(fn (AssertableInertia $page) => $page->where('bookings', fn ($all) => collect($all)->firstWhere('ref', $booking->ref)['payment']['isTaken'] === true));
        $this->send($booking)->assertExactJson(['status' => 'approved', 'reason' => null, 'isConfirmed' => false]);

        $this->assertSame('pending', $booking->refresh()->status);
        $this->assertSame(['Paid, but the coach is busy: choose a new coach'], $this->titles($this->admin));
        $this->assertSame([], $this->titles($this->coach));
    }

    public function test_an_unpaid_lesson_does_not_block_the_time_and_is_booked_once(): void
    {
        $book = fn (string $ref) => $this->actingAs($this->parent, 'customer')->postJson('/bookings', ['ref' => $ref, 'lesson_type' => 'private', 'length' => 60, 'date' => '2030-01-15',
            'start' => '16:00', 'coach' => 'puch', 'name' => 'Dara', 'swimmer_name' => 'Nita', 'contact' => '012345678']);
        $book('AQ-300115-001')->assertCreated();
        $book('AQ-300115-002')->assertCreated()->assertJsonPath('ref', 'AQ-300115-001')->assertJsonPath('payment.link', config('aquaholic.payment.links.30'))->assertJsonPath('payment.qr', fn (string $qr) => str_starts_with($qr, 'data:image/svg+xml;base64,'));

        $this->assertSame(1, Booking::count());
        $this->get('/book')->assertInertia(fn (AssertableInertia $page) => $page->has('booking.bookings', 0));
    }

    public function test_only_the_parent_of_the_lesson_can_send_a_real_picture(): void
    {
        $booking = $this->unpaid();
        $this->post("/bookings/{$booking->ref}/receipt", ['receipt' => $this->picture()], ['Accept' => 'application/json'])->assertUnauthorized();
        $this->send($booking, by: Customer::factory()->create())->assertNotFound();
        $this->send($booking, UploadedFile::fake()->create('receipt.pdf', 20, 'application/pdf'))->assertJsonValidationErrors('receipt');
        $this->assertSame(0, Payment::count());
    }

    public function test_a_parent_sees_the_receipt_of_their_own_paid_lesson(): void
    {
        $this->aiReads(['paid_at' => null]);
        $booking = $this->unpaid();
        $url = "/bookings/{$booking->ref}/receipt";
        $this->send($booking);
        $this->get('/account')->assertInertia(fn (AssertableInertia $page) => $page->where('bookings.0.receipt', null)); // not approved yet
        $this->get($url)->assertNotFound();

        $this->actingAs($this->admin, 'web')->put("/dashboard/bookings/{$booking->id}/payment/approve")->assertSessionHasNoErrors();

        $this->actingAs($this->parent, 'customer')->get('/account')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('bookings.0.receipt', ['amount' => 30, 'paidAt' => '2030-01-10 07:00', 'number' => '100200300400', 'image' => $url]));
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs(Customer::factory()->create(), 'customer')->get($url)->assertNotFound();
        Auth::guard('customer')->logout();
        $this->get($url)->assertRedirect();
    }

    public function test_an_admin_approves_or_sends_back_a_receipt(): void
    {
        $this->aiReads(['paid_at' => null]);
        $booking = $this->unpaid();
        $this->send($booking);
        $this->actingAs($this->admin, 'web');
        $this->get('/dashboard/bookings?status=payments')->assertInertia(fn (AssertableInertia $page) => $page->where('paymentsWaiting', 1)->missing('unpaid')
            ->where('bookings.data.0.payment.number', '100200300400'));
        $this->get('/dashboard/payments/'.$booking->payment->id.'/receipt')->assertOk();

        $this->put("/dashboard/bookings/{$booking->id}/payment/reject", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->put("/dashboard/bookings/{$booking->id}/payment/reject", ['reason' => 'We did not receive this money.'])->assertSessionHasNoErrors();
        $this->assertSame('We did not receive this money.', $booking->refresh()->toPay()['reason']);

        $this->send($booking)->assertJson(['status' => 'review']); // its number is free again
        $this->actingAs($this->admin, 'web')->put("/dashboard/bookings/{$booking->id}/payment/approve")->assertSessionHasNoErrors();
        $this->assertSame(['confirmed', $this->admin->id], [$booking->refresh()->status, $booking->payment()->first()->reviewed_by_id]);
        $this->assertSame(['New lesson booked'], $this->titles($this->coach));
        $this->put("/dashboard/bookings/{$booking->id}/payment/approve")->assertSessionHasErrors('status');
    }

    public function test_an_admin_marks_a_lesson_as_paid_without_a_receipt(): void
    {
        $booking = $this->unpaid();

        $this->actingAs($this->admin, 'web')->put("/dashboard/bookings/{$booking->id}/payment/approve")->assertSessionHasNoErrors();

        $this->assertSame('confirmed', $booking->refresh()->status);
    }

    public function test_staff_see_a_lesson_only_after_the_parent_sent_a_receipt(): void
    {
        $this->aiReads(['paid_at' => null]);
        $booking = $this->unpaid();
        $refs = fn (string $url) => collect($this->actingAs($this->admin, 'web')->get($url)->assertOk()->viewData('page')['props']['bookings']['data'])->pluck('ref')->all();

        foreach (['', '?status=all', '?status=unpaid', '?status=payments'] as $list) {
            $this->assertSame([], $refs('/dashboard/bookings'.$list));
        }
        $this->get('/dashboard/bookings?booking='.$booking->id)->assertInertia(fn (AssertableInertia $page) => $page->where('openBooking', null));
        $this->get('/dashboard/customers')->assertInertia(fn (AssertableInertia $page) => $page->where('customers.data.0.bookings', 0));
        $this->assertSame([[], []], [$this->titles($this->admin), $this->titles($this->coach)]);

        $this->send($booking)->assertJson(['status' => 'review']);
        $this->assertSame([$booking->ref], $refs('/dashboard/bookings?status=all'));
        $this->get('/dashboard/bookings?booking='.$booking->id)->assertInertia(fn (AssertableInertia $page) => $page->where('openBooking.ref', $booking->ref));
        $this->assertCount(1, $this->titles($this->admin));
        $this->assertSame([], $this->titles($this->coach));
    }

    public function test_coaches_do_not_see_unpaid_lessons_or_money(): void
    {
        $this->unpaid();
        $this->unpaid(['status' => 'confirmed', 'start_time' => '17:30']);

        $this->actingAs($this->coach, 'web')->get('/dashboard/coaches/puch/schedule?date=2030-01-15')->assertInertia(fn (AssertableInertia $page) => $page->has('calendar.bookings', 1)
            ->missing('calendar.bookings.0.price')->missing('calendar.bookings.0.payment'));
        $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->has('lessons', 1));
        $this->get('/dashboard/bookings')->assertForbidden();
    }
}
