<?php

namespace Tests\Feature;

use App\Models\Coach;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
    }

    private function coachUser(string $slug): User
    {
        return User::factory()->create(['role' => 'coach', 'coach_id' => Coach::where('slug', $slug)->value('id')]);
    }

    public function test_public_pages_load(): void
    {
        foreach (['/', '/about', '/programmes', '/coaches', '/pricing', '/news', '/contact', '/book', '/login'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/lessons.html')->assertRedirect('/programmes');
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_can_open_every_dashboard_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (['/dashboard', '/dashboard/bookings', '/dashboard/enquiries', '/dashboard/coaches', '/dashboard/news',
            '/dashboard/prices', '/dashboard/users', '/dashboard/coaches/puch/profile', '/dashboard/coaches/puch/schedule'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_coach_can_manage_only_their_own_profile_and_schedule(): void
    {
        $coach = $this->coachUser('puch');

        $this->actingAs($coach)->get('/dashboard/coaches/puch/profile')->assertOk();
        $this->actingAs($coach)->get('/dashboard/coaches/puch/schedule')->assertOk();
        $this->actingAs($coach)->get('/dashboard/coaches/imra/profile')->assertForbidden();
        $this->actingAs($coach)->get('/dashboard/coaches/imra/schedule')->assertForbidden();
        $this->actingAs($coach)->put('/dashboard/coaches/imra/schedule', ['hours' => []])->assertForbidden();
    }

    public function test_coach_can_set_their_telegram_link(): void
    {
        $coach = $this->coachUser('puch');
        $save = fn (?string $telegram) => $this->actingAs($coach)
            ->post('/dashboard/coaches/puch/profile', ['name' => 'Puch', 'role' => 'Swimming coach', 'telegram' => $telegram]);
        $saved = fn () => Coach::where('slug', 'puch')->value('telegram');

        $save('https://t.me/coach_puch')->assertSessionHasNoErrors();
        $this->assertSame('https://t.me/coach_puch', $saved());
        $save('@puch_swim')->assertSessionHasNoErrors();
        $this->assertSame('https://t.me/puch_swim', $saved());
        $save('https://example.com/puch')->assertSessionHasErrors('telegram');
        $save(null)->assertSessionHasNoErrors();
        $this->assertNull($saved());
    }

    public function test_coach_cannot_open_admin_pages(): void
    {
        $coach = $this->coachUser('puch');

        foreach (['/dashboard/bookings', '/dashboard/enquiries', '/dashboard/coaches', '/dashboard/news', '/dashboard/prices', '/dashboard/users'] as $url) {
            $this->actingAs($coach)->get($url)->assertForbidden();
        }
    }

    public function test_admin_account_can_have_an_optional_coach_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $save = fn (string $role, ?string $coach) => $this->actingAs($admin)
            ->put("/dashboard/users/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'role' => $role, 'coach' => $coach]);

        $save('admin', 'puch')->assertSessionHasNoErrors();
        $this->assertSame('puch', $admin->refresh()->coach->slug);
        $this->assertSame('admin', $admin->role);
        $this->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page->where('auth.user.coach.slug', 'puch'));

        $save('admin', null)->assertSessionHasNoErrors();
        $this->assertNull($admin->refresh()->coach_id);
    }

    public function test_coach_account_needs_a_coach_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coach = $this->coachUser('puch');

        $this->actingAs($admin)
            ->put("/dashboard/users/{$coach->id}", ['name' => $coach->name, 'email' => $coach->email, 'role' => 'coach', 'coach' => null])
            ->assertSessionHasErrors('coach');
        $this->assertNotNull($coach->refresh()->coach_id);
    }

    public function test_coach_can_save_weekly_hours(): void
    {
        $coach = $this->coachUser('puch');

        $this->actingAs($coach)->put('/dashboard/coaches/puch/schedule', [
            'hours' => [['weekday' => 'mon', 'start' => '08:00', 'end' => '11:00']],
        ])->assertRedirect();

        $this->assertDatabaseHas('coach_availabilities', ['coach_id' => $coach->coach_id, 'weekday' => 'mon']);
        $this->assertSame(1, Coach::find($coach->coach_id)->availabilities()->count());
    }

    public function test_coach_logs_in_with_the_same_form(): void
    {
        $coach = $this->coachUser('puch');

        $this->post('/login', ['email' => $coach->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($coach);
    }

    public function test_wrong_password_is_refused(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/login', ['email' => $admin->email, 'password' => 'not-the-password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_logs_in_with_the_same_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_user_can_log_in_with_username(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'username' => 'boss']);

        $this->post('/login', ['email' => 'boss', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_wrong_username_is_refused(): void
    {
        User::factory()->create(['role' => 'admin', 'username' => 'boss']);

        $this->post('/login', ['email' => 'nobody', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
