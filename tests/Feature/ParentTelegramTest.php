<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\Customer;
use App\Models\LessonType;
use App\Models\User;
use App\Support\ParentTelegram;
use Database\Seeders\SiteSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ParentTelegramTest extends TestCase
{
    use RefreshDatabase;

    /** What Telegram answers; null when it can't be reached. */
    private ?int $answer = 200;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        $this->withoutDefer();
        $this->travelTo('2030-01-14 11:00:00'); // 18:00 in Phnom Penh
        config(['inertia.ssr.enabled' => false, 'services.telegram.bot_token' => '123:secret-token', 'services.telegram.bot_username' => 'ClubBot']);
        Http::preventStrayRequests();
        Http::fake(fn (Request $request) => $this->answer === null
            ? throw new ConnectionException('failed for '.$request->url())
            : Http::response(['ok' => $this->answer === 200, 'description' => 'reason', 'result' => ['username' => 'clubbot', 'url' => '']], $this->answer));
    }

    /** @param  array<string, mixed>  $update */
    private function fromTelegram(array $update, ?string $secret = null): TestResponse
    {
        return $this->postJson('/telegram/webhook', $update, ['X-Telegram-Bot-Api-Secret-Token' => $secret ?? ParentTelegram::webhookSecret()]);
    }

    private function write(string $text, int $chat = 555, string $type = 'private'): TestResponse
    {
        return $this->fromTelegram(['message' => ['text' => $text, 'chat' => ['id' => $chat, 'type' => $type]]]);
    }

    private function connectCode(Customer $customer): string
    {
        $url = $this->actingAs($customer, 'customer')->get('/account/telegram')->headers->get('Location');
        $this->assertMatchesRegularExpression('#^https://t\.me/ClubBot\?start=[A-Za-z0-9]{48}$#', $url);

        return explode('=', $url)[1];
    }

    private function connected(): Customer
    {
        return Customer::factory()->create(['telegram_chat_id' => 555, 'telegram_connected_at' => now()]);
    }

    /** @param  array<string, mixed>  $changes */
    private function lesson(Customer $customer, array $changes = []): Booking
    {
        return Booking::create(['ref' => 'AQ-'.fake()->unique()->numerify('######'), 'lesson_type_id' => LessonType::value('id'), 'coach_id' => Coach::firstWhere('slug', 'puch')->id,
            'customer_id' => $customer->id, 'date' => '2030-01-15', 'start_time' => '16:00', 'length' => 60, 'customer_name' => 'Dara', 'swimmer_name' => 'Nita <3',
            'contact' => '012345678', 'status' => 'confirmed', ...$changes]);
    }

    /** @return list<string> the first line of each message */
    private function titles(): array
    {
        return Http::recorded()->map(fn (array $pair) => strip_tags(strtok($pair[0]['text'], "\n")))->all();
    }

    public function test_a_parent_connects_by_pressing_start(): void
    {
        $customer = Customer::factory()->create(['name' => 'Dara & Co']);
        $code = $this->connectCode($customer);

        $this->write('/start '.$code)->assertOk()->assertJson(['method' => 'sendMessage', 'chat_id' => 555])->assertSee('Dara &amp; Co', false);

        $this->assertSame(555, $customer->refresh()->telegram_chat_id);
        $this->assertNotNull($customer->telegram_connected_at);
        $this->get('/account')->assertInertia(fn (AssertableInertia $page) => $page->where('telegram', ['isConnected' => true, 'on' => ['booking' => true, 'reminder' => true, 'change' => true]]));

        // the code works once
        $this->write('/start '.$code, 666)->assertSee('too old');
        $this->assertSame(555, $customer->refresh()->telegram_chat_id);
    }

    public function test_an_old_or_made_up_code_connects_nobody(): void
    {
        $code = $this->connectCode($customer = Customer::factory()->create());
        $this->travel(16)->minutes();

        $this->write('/start '.$code)->assertSee('too old');
        $this->write('/start made-up')->assertSee('too old');
        $this->write('/start')->assertSee('press Connect Telegram');
        $this->assertNull($customer->refresh()->telegram_chat_id);
    }

    public function test_a_chat_belongs_to_the_account_that_connected_last(): void
    {
        $first = $this->connected();
        $second = Customer::factory()->create();

        $this->write('/start '.$this->connectCode($second));

        $this->assertSame([null, 555], [$first->refresh()->telegram_chat_id, $second->refresh()->telegram_chat_id]);
    }

    public function test_only_telegram_can_use_the_webhook(): void
    {
        $code = $this->connectCode($customer = Customer::factory()->create());
        $update = ['message' => ['text' => '/start '.$code, 'chat' => ['id' => 555, 'type' => 'private']]];

        $this->postJson('/telegram/webhook', $update)->assertForbidden();
        $this->fromTelegram($update, 'wrong')->assertForbidden();
        $this->assertNull($customer->refresh()->telegram_chat_id);

        $this->write('/start '.$code, -100, 'group')->assertExactJson([]); // a group would show the lessons to others
        $this->assertNull($customer->refresh()->telegram_chat_id);
    }

    public function test_guests_can_not_connect_and_the_card_is_hidden_without_a_bot(): void
    {
        $this->get('/account/telegram')->assertRedirect('/login');
        config(['services.telegram.bot_token' => null]);

        $this->actingAs(Customer::factory()->create(), 'customer')->get('/account/telegram')->assertNotFound();
        $this->get('/account')->assertInertia(fn (AssertableInertia $page) => $page->where('telegram', null));
        $this->fromTelegram([])->assertForbidden();
    }

    public function test_new_parents_are_offered_the_bot_and_can_skip_it(): void
    {
        $setup = ['phone' => '012345678', 'password' => 'swim-fast-1', 'password_confirmation' => 'swim-fast-1'];
        $this->actingAs(Customer::factory()->notSetUp()->create(), 'customer')->get('/book'); // came to book
        $offer = $this->post('/account/setup', $setup)->headers->get('Location');

        $this->assertStringEndsWith('/account/telegram/offer?next=%2Fbook', $offer);
        $this->get($offer)->assertInertia(fn (AssertableInertia $page) => $page->component('account-telegram')->where('next', '/book')->where('telegram.isConnected', false));
        $this->get('/account/telegram/offer?next=https://evil.example')->assertInertia(fn (AssertableInertia $page) => $page->where('next', '/account'));

        // not asked when connected already, or without a bot
        $this->assertSame('/book', ParentTelegram::afterSignUp($this->connected(), '/book'));
        config(['services.telegram.bot_token' => null]);
        $this->assertSame('/book', ParentTelegram::afterSignUp(Customer::factory()->create(), '/book'));
        $this->get('/account/telegram/offer')->assertRedirect('/account');
    }

    public function test_admins_see_who_is_connected(): void
    {
        $this->connected();

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/dashboard/customers')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('customers.data.0.hasTelegramBot', true)->where('customers.data.0.provider', 'google')->missing('customers.data.0.telegram_chat_id'));
    }

    public function test_each_kind_of_message_can_be_turned_off(): void
    {
        $customer = $this->connected();
        $lesson = $this->lesson($customer);
        $turn = fn (string $kind, bool $on) => $this->actingAs($customer, 'customer')->put('/account/telegram', ['kind' => $kind, 'on' => $on]);
        $turn('payment', false)->assertSessionHasErrors('kind');
        $turn('reminder', false)->assertSessionHasNoErrors();
        $turn('reminder', false);
        $this->assertSame(['reminder'], $customer->refresh()->telegram_off);

        $this->artisan('lessons:remind')->expectsOutput('0 reminders sent.');
        app('auth')->shouldUse('web');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->put("/dashboard/bookings/{$lesson->id}", ['status' => 'cancelled', 'cancelled_by' => 'club', 'cancel_reason' => 'Rain']);
        $this->assertSame(['Lesson cancelled'], $this->titles());

        $turn('reminder', true);
        $this->assertTrue($customer->refresh()->getsTelegram('reminder'));
    }

    public function test_messages_are_turned_off_and_on_in_the_bot_and_disconnected_on_the_website(): void
    {
        $customer = $this->connected();
        $this->write('/stop')->assertSee('are off');
        $this->assertFalse($customer->refresh()->getsTelegram('booking'));
        $this->write('/start')->assertSee('are on');
        $this->assertTrue($customer->refresh()->getsTelegram('booking'));

        $this->actingAs($customer, 'customer')->delete('/account/telegram')->assertRedirect();
        $this->assertNull($customer->refresh()->telegram_chat_id);
    }

    public function test_blocking_the_bot_disconnects(): void
    {
        $customer = $this->connected();

        $this->fromTelegram(['my_chat_member' => ['chat' => ['id' => 555, 'type' => 'private'], 'new_chat_member' => ['status' => 'kicked']]])->assertOk();

        $this->assertNull($customer->refresh()->telegram_chat_id);
    }

    public function test_a_parent_who_books_gets_a_confirmation(): void
    {
        $this->actingAs($this->connected(), 'customer')->postJson('/bookings', ['ref' => 'AQ-300115-001', 'lesson_type' => 'private', 'length' => 60, 'date' => '2030-01-15',
            'start' => '16:00', 'coach' => 'puch', 'name' => 'Dara', 'swimmer_name' => 'Nita <3', 'contact' => '012345678', 'location' => 'Sofitel'])->assertCreated();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.telegram.org/bot123:secret-token/sendMessage' && $request['chat_id'] === 555
            && $request['text'] === "<b>Lesson confirmed</b>\n\nSwimmer: Nita &lt;3\nDate: Tuesday 15 January 2030\nTime: 4:00 PM (60 min)\nCoach: ".Coach::firstWhere('slug', 'puch')->name."\nLocation: Sofitel");
    }

    public function test_a_parent_hears_what_staff_change(): void
    {
        $lesson = $this->lesson($this->connected());
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->put("/dashboard/bookings/{$lesson->id}/schedule", ['date' => '2030-01-16', 'start' => '17:00'])->assertSessionHasNoErrors();
        $this->assertStringContainsString('Time: 5:00 PM (60 min)', Http::recorded()->last()[0]['text']);
        $this->assertStringContainsString('Was: Tue 15 Jan, 4:00 PM', Http::recorded()->last()[0]['text']);
        $this->put("/dashboard/bookings/{$lesson->id}", ['status' => 'confirmed', 'coach' => 'somavattey'])->assertSessionHasNoErrors();
        $this->put("/dashboard/bookings/{$lesson->id}", ['status' => 'confirmed', 'coach' => 'somavattey'])->assertSessionHasNoErrors(); // nothing new
        $this->put("/dashboard/bookings/{$lesson->id}", ['status' => 'cancelled', 'cancelled_by' => 'club', 'cancel_reason' => 'For staff only'])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('For staff only', Http::recorded()->last()[0]['text']);
        $this->put("/dashboard/bookings/{$lesson->id}", ['status' => 'confirmed', 'coach' => 'somavattey'])->assertSessionHasNoErrors();
        $this->delete("/dashboard/bookings/{$lesson->id}")->assertSessionHasNoErrors();

        $this->assertSame(['Lesson moved to a new time', 'Your lesson has a new coach', 'Lesson cancelled', 'Lesson confirmed', 'Lesson cancelled'], $this->titles());
    }

    public function test_no_message_for_past_lessons_or_parents_who_do_not_want_them(): void
    {
        $customer = $this->connected();
        $past = $this->lesson($customer, ['date' => '2030-01-13']);
        $coming = $this->lesson($customer);
        $admin = User::factory()->create(['role' => 'admin']);
        $cancel = fn (Booking $lesson) => $this->actingAs($admin)->put("/dashboard/bookings/{$lesson->id}", ['status' => 'cancelled', 'cancelled_by' => 'club', 'cancel_reason' => 'Rain'])->assertSessionHasNoErrors();

        $cancel($past);
        $customer->update(['telegram_off' => ParentTelegram::KINDS]);
        $cancel($coming);
        $customer->update(['telegram_off' => null, 'disabled_at' => now()]);
        $this->artisan('lessons:remind')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_tomorrows_lessons_are_reminded_once(): void
    {
        $customer = $this->connected();
        $this->lesson($customer);
        $this->lesson($customer, ['start_time' => '17:00', 'status' => 'cancelled']);
        $this->lesson($customer, ['date' => '2030-01-16']);
        $this->lesson(Customer::factory()->create()); // not connected

        $this->artisan('lessons:remind')->expectsOutput('1 reminders sent.');
        $this->artisan('lessons:remind')->expectsOutput('0 reminders sent.');

        $this->assertSame(['Reminder: swimming lesson tomorrow'], $this->titles());
    }

    public function test_reminders_run_at_six_in_the_evening(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('lessons:remind');
        $event = collect(app(Schedule::class)->events())->sole();

        $this->assertTrue($event->isDue($this->app));
        $this->travel(1)->hours();
        $this->assertFalse($event->isDue($this->app));
    }

    public function test_trouble_at_telegram_does_not_stop_a_booking_and_never_logs_the_token(): void
    {
        $customer = $this->connected();
        $lesson = $this->lesson($customer);
        $log = Log::spy();

        $this->answer = null;
        $this->assertFalse(ParentTelegram::send($customer, 'Hi'));
        $this->answer = 400;
        $this->actingAs(User::factory()->create(['role' => 'admin']))->put("/dashboard/bookings/{$lesson->id}/schedule", ['date' => '2030-01-16', 'start' => '17:00'])->assertSessionHasNoErrors();
        $log->shouldHaveReceived('warning')->twice()->withArgs(fn (string $message) => ! str_contains($message, 'secret-token'));
        $this->assertNotNull($customer->refresh()->telegram_chat_id);

        $this->answer = 403; // they blocked the bot
        ParentTelegram::send($customer, 'Hi');
        $this->assertNull($customer->refresh()->telegram_chat_id);
    }

    public function test_the_webhook_is_registered_with_a_secret(): void
    {
        $this->artisan('telegram:webhook')->assertSuccessful();

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/setWebhook') && $request['url'] === route('telegram.webhook')
            && $request['secret_token'] === ParentTelegram::webhookSecret());
        config(['services.telegram.bot_username' => 'AnotherBot']);
        $this->artisan('telegram:webhook')->assertFailed();
    }
}
