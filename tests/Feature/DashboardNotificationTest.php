<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\LessonType;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class DashboardNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $puch;

    private User $imra;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        $this->admin = User::factory()->create(['role' => 'admin']);
        [$this->puch, $this->imra] = array_map(fn (string $slug) => User::factory()->create([
            'role' => 'coach', 'coach_id' => Coach::where('slug', $slug)->value('id'),
        ]), ['puch', 'imra']);
    }

    private function booking(?User $coach): Booking
    {
        return Booking::create([
            'ref' => 'A', 'lesson_type_id' => LessonType::value('id'), 'coach_id' => $coach?->coach_id, 'date' => '2030-01-15',
            'start_time' => '16:00', 'length' => 60, 'status' => 'pending', 'customer_name' => 'Dara', 'contact' => '012345678',
        ]);
    }

    /** @return list<string> */
    private function titles(User $user): array
    {
        return $user->notifications()->get()->pluck('data.title')->all();
    }

    public function test_a_website_booking_tells_admins_and_its_coach(): void
    {
        $this->travelTo('2030-01-10');
        $older = $this->booking($this->puch); // still waiting for the same time
        $this->sendAsUser('/bookings', [
            'ref' => 'AQ-300115-ABC', 'lesson_type' => 'private', 'length' => 60, 'date' => '2030-01-15', 'start' => '16:00',
            'coach' => 'puch', 'name' => 'Dara', 'swimmer_name' => 'Dara', 'contact' => '012345678',
        ])->assertCreated();
        $this->assertSame([], [...$this->titles($this->admin), ...$this->titles($this->puch)]); // not paid yet

        $this->payFor(Booking::where('status', 'unpaid')->sole());

        $this->assertEqualsCanonicalizing(['Paid lesson confirmed', 'Choose a new coach: '.$older->coach->name.' is busy'], $this->titles($this->admin));
        $this->assertSame(['New lesson booked'], $this->titles($this->puch));
        $this->assertSame([], $this->titles($this->imra));
    }

    public function test_disabled_accounts_are_not_told(): void
    {
        $this->puch->update(['disabled_at' => now()]);
        $second = User::factory()->create(['role' => 'admin', 'disabled_at' => now()]);

        $this->actingAs($this->admin)->put("/dashboard/bookings/{$this->booking(null)->id}", ['status' => 'confirmed', 'coach' => 'puch']);
        $this->sendAsUser('/enquiries', ['message' => 'Which day is best?'])->assertCreated();

        $this->assertSame([], [...$this->titles($this->puch), ...$this->titles($second)]);
        $this->assertSame(['New question'], $this->titles($this->admin));
    }

    public function test_a_question_tells_admins_only(): void
    {
        $this->sendAsUser('/enquiries', ['message' => 'Which day is best?'])->assertCreated();

        $this->assertSame(['New question'], $this->titles($this->admin));
        $this->assertSame([], $this->titles($this->puch));
    }

    public function test_assigning_and_moving_a_lesson_tells_the_coaches_involved(): void
    {
        $booking = $this->booking(null);

        $this->actingAs($this->admin)->put("/dashboard/bookings/{$booking->id}", ['status' => 'confirmed', 'coach' => 'puch']);
        $this->assertSame(['Lesson confirmed'], $this->titles($this->puch));

        $this->actingAs($this->admin)->put("/dashboard/bookings/{$booking->id}", ['status' => 'confirmed', 'coach' => 'imra']);
        $this->assertSame(['Lesson confirmed'], $this->titles($this->imra));
        $this->assertContains('Lesson moved to another coach', $this->titles($this->puch));
        $this->assertSame([], $this->titles($this->admin));
    }

    public function test_coach_cancelling_tells_admins_who_and_why(): void
    {
        $booking = $this->booking($this->puch);

        $this->actingAs($this->puch)->put("/dashboard/bookings/{$booking->id}", [
            'status' => 'cancelled', 'cancelled_by' => 'coach', 'cancel_reason' => 'Sick',
        ]);

        $this->assertSame('Dara, Tue 15 Jan at 16:00. By coach: Sick', $this->admin->notifications()->first()->data['body']);
        $this->assertSame([], $this->titles($this->puch));
    }

    public function test_each_account_sees_and_opens_only_its_own(): void
    {
        $this->sendAsUser('/enquiries', ['message' => 'Which day is best?']);
        $notice = $this->admin->notifications()->first();

        $this->actingAs($this->puch)->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('notifications.unread', 0)->has('notifications.items', 0));
        $this->actingAs($this->puch)->post("/dashboard/notifications/{$notice->id}")->assertNotFound();

        $this->actingAs($this->admin)->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('notifications.unread', 1)->where('notifications.items.0.title', 'New question'));
        $this->actingAs($this->admin)->post("/dashboard/notifications/{$notice->id}")->assertRedirect('/dashboard/enquiries');
        $this->assertNotNull($notice->refresh()->read_at);
    }

    public function test_everyone_deletes_only_their_own_notifications(): void
    {
        $other = User::factory()->create(['role' => 'admin']);
        $this->sendAsUser('/enquiries', ['message' => 'Which day is best?']);
        $this->actingAs($this->admin);

        $this->delete('/dashboard/notifications/'.$other->notifications()->sole()->id)->assertNotFound();
        $this->delete('/dashboard/notifications/'.$this->admin->notifications()->sole()->id)->assertRedirect();

        $this->assertSame([0, 1], [$this->admin->notifications()->count(), $other->notifications()->count()]);
    }

    public function test_mark_all_as_read_leaves_other_accounts_alone(): void
    {
        $other = User::factory()->create(['role' => 'admin']);
        $this->sendAsUser('/enquiries', ['message' => 'Which day is best?']);

        $this->actingAs($this->admin)->post('/dashboard/notifications/read')->assertRedirect();

        $this->assertSame([0, 1], [$this->admin->unreadNotifications()->count(), $other->unreadNotifications()->count()]);
    }
}
