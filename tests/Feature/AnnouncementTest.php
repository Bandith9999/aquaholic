<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/dashboard/announcements';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDefer();
        config(['services.telegram.bot_token' => '123:secret-token', 'services.telegram.bot_username' => 'ClubBot']);
        Http::preventStrayRequests();
        Http::fake(fn (Request $request) => Http::response(['ok' => $request['chat_id'] !== 13], $request['chat_id'] === 13 ? 403 : 200));
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    /** @param  array<string, mixed>  $data */
    private function parentWithChat(int $chat, array $data = []): Customer
    {
        return Customer::factory()->create(['telegram_chat_id' => $chat, 'telegram_connected_at' => now(), ...$data]);
    }

    /** @return list<int> */
    private function chats(): array
    {
        return Http::recorded()->map(fn (array $pair) => $pair[0]['chat_id'])->values()->all();
    }

    public function test_an_announcement_goes_to_every_connected_parent(): void
    {
        $this->parentWithChat(11);
        $this->parentWithChat(12);
        $blocked = $this->parentWithChat(13);
        $this->parentWithChat(14, ['telegram_stopped' => true]);
        $this->parentWithChat(15, ['disabled_at' => now()]);
        Customer::factory()->create();
        $this->actingAs($this->admin)->get(self::URL)->assertInertia(fn (AssertableInertia $page) => $page->component('dashboard/announcements')->where('audience', 3)->where('parents', 5));

        $this->post(self::URL, ['message' => "Pool closed <Friday> & Sunday\nSee you Monday"])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame([11, 12, 13], $this->chats());
        Http::assertSent(fn (Request $request) => $request['text'] === "<b>Aquaholic Swim Club</b>\n\nPool closed &lt;Friday&gt; &amp; Sunday\nSee you Monday");
        $this->assertNull($blocked->refresh()->telegram_chat_id);
        $this->get(self::URL)->assertInertia(fn (AssertableInertia $page) => $page->where('announcements.data.0.sentCount', 2)
            ->where('announcements.data.0.isFinished', true)->where('announcements.data.0.by', $this->admin->name));
    }

    public function test_sending_goes_on_where_it_stopped_and_reaches_nobody_twice(): void
    {
        $this->parentWithChat(11);
        $this->parentWithChat(12);
        $announcement = Announcement::factory()->create();
        $this->travel(1)->minutes();
        $this->parentWithChat(16); // connected later
        $announcement->deliver(0); // no time at all
        $this->assertNull($announcement->refresh()->finished_at);
        $announcement->update(['last_customer_id' => Customer::firstWhere('telegram_chat_id', 11)->id, 'sent_count' => 1]);

        $lock = Cache::lock('announcement:'.$announcement->id, 60);
        $lock->get();
        $this->artisan('announcements:send'); // someone else is sending it
        $this->assertSame([], $this->chats());
        $lock->release();

        $this->artisan('announcements:send')->assertSuccessful();
        $this->artisan('announcements:send')->assertSuccessful();

        $this->assertSame([12], $this->chats());
        $this->assertSame(2, $announcement->refresh()->sent_count);
        $this->assertNotNull($announcement->finished_at);
    }

    public function test_an_announcement_needs_a_message_and_somebody_to_read_it(): void
    {
        $this->actingAs($this->admin)->post(self::URL, ['message' => 'Hello'])->assertSessionHasErrors(['message' => 'No parent has connected Telegram yet.']);
        $this->parentWithChat(11);
        $this->post(self::URL, ['message' => ' '])->assertSessionHasErrors('message');
        $this->post(self::URL, ['message' => str_repeat('a', 3001)])->assertSessionHasErrors('message');

        $this->assertSame(0, Announcement::count());
        Http::assertNothingSent();
    }

    public function test_only_admins_send_announcements(): void
    {
        $parent = $this->parentWithChat(11);
        $this->actingAs($parent, 'customer')->post(self::URL, ['message' => 'Hi'])->assertRedirect('/login');
        app('auth')->shouldUse('web');
        $this->actingAs(User::factory()->create(['role' => 'coach']));
        $this->get(self::URL)->assertForbidden();
        $this->post(self::URL, ['message' => 'Hi'])->assertForbidden();

        Http::assertNothingSent();
    }
}
