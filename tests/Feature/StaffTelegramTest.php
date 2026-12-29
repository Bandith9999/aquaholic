<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\Customer;
use App\Models\LessonType;
use App\Models\User;
use App\Support\TelegramBot;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class StaffTelegramTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/dashboard/telegram';

    private User $coach;

    private int $status = 200;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        $this->withoutDefer();
        config(['inertia.ssr.enabled' => false, 'services.telegram.bot_token' => '123:secret-token', 'services.telegram.bot_username' => 'ClubBot']);
        Http::preventStrayRequests();
        Http::fake(fn () => Http::response(['ok' => $this->status === 200], $this->status));
        $this->coach = User::factory()->create(['role' => 'coach', 'name' => 'Puch', 'coach_id' => Coach::firstWhere('slug', 'puch')->id]);
    }

    private function write(string $text, ?string $username = 'coach_puch', int $chat = 555): TestResponse
    {
        return $this->postJson('/telegram/webhook', ['message' => ['text' => $text, 'chat' => ['id' => $chat, 'type' => 'private'], 'from' => array_filter(['id' => $chat, 'username' => $username])]],
            ['X-Telegram-Bot-Api-Secret-Token' => TelegramBot::webhookSecret()]);
    }

    private function connect(User $user, ?string $username = 'coach_puch', int $chat = 555): TestResponse
    {
        $url = $this->actingAs($user, 'web')->get(self::URL)->headers->get('Location');
        $this->assertStringStartsWith('https://t.me/ClubBot?start=', $url);

        return $this->write('/start '.explode('=', $url)[1], $username, $chat);
    }

    private function publicLink(): ?string
    {
        return Coach::firstWhere('slug', 'puch')->telegram;
    }

    private function lesson(): Booking
    {
        return Booking::create(['ref' => 'A', 'lesson_type_id' => LessonType::value('id'), 'coach_id' => $this->coach->coach_id, 'date' => '2030-01-15',
            'start_time' => '16:00', 'length' => 60, 'status' => 'confirmed', 'customer_name' => 'Dara <3', 'contact' => '012345678']);
    }

    public function test_a_coach_connects_their_own_telegram(): void
    {
        $this->connect($this->coach)->assertOk()->assertSee('Connected')->assertSee('Puch');

        $this->assertSame([555, 'coach_puch'], [$this->coach->refresh()->telegram_chat_id, $this->coach->telegram_username]);
        $this->assertSame('https://t.me/coach_puch', $this->publicLink());
        $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('auth.user.telegram', ['isConnected' => true, 'isOn' => true, 'username' => 'coach_puch', 'isShown' => true]));

        // hidden on the website, but still connected
        $this->put(self::URL, ['show' => false])->assertSessionHasNoErrors();
        $this->assertNull($this->publicLink());
        $this->assertTrue($this->coach->refresh()->getsTelegram());
        $this->put(self::URL, ['show' => true]);
        $this->assertSame('https://t.me/coach_puch', $this->publicLink());

        $this->delete(self::URL)->assertRedirect();
        $this->assertSame([null, null, null], [$this->coach->refresh()->telegram_chat_id, $this->coach->telegram_username, $this->publicLink()]);
    }

    public function test_telegram_without_a_username_connects_without_a_website_link(): void
    {
        $this->connect($this->coach, null);

        $this->assertTrue($this->coach->refresh()->getsTelegram());
        $this->assertNull($this->publicLink());
    }

    public function test_a_connected_coach_gets_their_notifications_in_telegram(): void
    {
        $this->connect($this->coach);
        $other = User::factory()->create(['role' => 'coach', 'coach_id' => Coach::firstWhere('slug', 'imra')->id, 'telegram_chat_id' => 777]);
        $lesson = $this->lesson();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin, 'web')->put("/dashboard/bookings/{$lesson->id}/schedule", ['date' => '2030-01-16', 'start' => '17:00'])->assertSessionHasNoErrors();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request['chat_id'] === 555
            && $request['text'] === "🔔 <b>Lesson moved</b>\n\n📅 Wed 16 Jan, 5:00 PM\nWas Tue 15 Jan, 4:00 PM\n👤 Dara &lt;3"
            && $request['reply_markup']['inline_keyboard'][0][0]['url'] === url('/dashboard/calendar?date=2030-01-16'));
        $this->assertSame(1, $this->coach->notifications()->count()); // still under the bell too
        $this->assertSame(0, $other->notifications()->count());
    }

    public function test_no_messages_when_stopped_disabled_or_blocked(): void
    {
        $this->connect($this->coach);
        $lesson = $this->lesson();
        $admin = User::factory()->create(['role' => 'admin']);
        $move = fn (string $start) => $this->actingAs($admin, 'web')->put("/dashboard/bookings/{$lesson->id}/schedule", ['date' => '2030-01-15', 'start' => $start])->assertSessionHasNoErrors();

        $this->write('/stop')->assertSee('Messages off');
        $move('10:00');
        $this->write('/start')->assertSee('Messages on');
        $this->coach->refresh()->update(['disabled_at' => now()]);
        $move('11:00');
        Http::assertNothingSent();

        $this->coach->update(['disabled_at' => null]);
        $this->status = 403;
        $move('12:00');
        $this->assertNull($this->coach->refresh()->telegram_chat_id);
    }

    public function test_one_telegram_is_for_staff_or_a_parent_but_not_both(): void
    {
        $parent = Customer::factory()->create(['telegram_chat_id' => 555, 'telegram_connected_at' => now()]);
        $this->connect($this->coach);
        $this->assertSame([null, 555], [$parent->refresh()->telegram_chat_id, $this->coach->refresh()->telegram_chat_id]);

        $code = explode('=', TelegramBot::connectUrl($parent))[1];
        $this->write('/start '.$code)->assertOk()->assertSee('belongs to a staff account');
        $this->assertSame([null, 555], [$parent->refresh()->telegram_chat_id, $this->coach->refresh()->telegram_chat_id]);

        // nor two staff accounts
        $admin = User::factory()->create(['role' => 'admin']);
        $this->connect($admin);
        $this->assertSame([null, 555], [$this->coach->refresh()->telegram_chat_id, $admin->refresh()->telegram_chat_id]);
    }

    public function test_nobody_connects_for_someone_else(): void
    {
        $this->get(self::URL)->assertRedirect('/login');
        $this->actingAs(Customer::factory()->create(), 'customer')->get(self::URL)->assertRedirect('/login');

        // the link on the website profile is no longer typed
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'web')->post('/dashboard/coaches/puch/profile', ['name' => 'Puch', 'role' => 'Swimming coach', 'telegram' => 'https://t.me/someone'])->assertSessionHasNoErrors();
        $this->assertNull($this->publicLink());
    }

    public function test_admins_see_which_staff_are_connected(): void
    {
        $this->connect($this->coach);

        $users = $this->actingAs(User::factory()->create(['role' => 'admin']), 'web')->get('/dashboard/users')->viewData('page')['props']['users'];

        $row = collect($users)->firstWhere('username', $this->coach->username);
        $this->assertSame([true, 'coach_puch'], [$row['hasTelegramBot'], $row['telegramName']]);
        $this->assertStringNotContainsString('telegram_chat_id', json_encode($users));
    }
}
