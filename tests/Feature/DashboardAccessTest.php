<?php

namespace Tests\Feature;

use App\Models\Coach;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

        foreach (['/dashboard', '/dashboard/bookings', '/dashboard/enquiries', '/dashboard/news',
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

    public function test_staff_can_change_their_own_password(): void
    {
        $coach = $this->coachUser('puch'); // factory password: "password"
        $change = fn (string $current, string $new, string $again) => $this->actingAs($coach)->from('/dashboard')
            ->put('/dashboard/password', ['current_password' => $current, 'password' => $new, 'password_confirmation' => $again]);

        $change('wrong-one', 'new-secret-1', 'new-secret-1')->assertSessionHasErrors('current_password');
        $change('password', 'new-secret-1', 'new-secret-2')->assertSessionHasErrors('password');
        $change('password', 'short', 'short')->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password', $coach->fresh()->password));

        $change('password', 'new-secret-1', 'new-secret-1')->assertSessionHasNoErrors()->assertRedirect('/dashboard');
        $this->assertTrue(Hash::check('new-secret-1', $coach->fresh()->password));
        $this->get('/dashboard')->assertOk(); // still signed in here
    }

    public function test_changed_password_signs_out_other_devices(): void
    {
        $coach = $this->coachUser('puch');
        $this->post('/login', ['username' => $coach->username, 'password' => 'password']);
        $this->get('/dashboard')->assertOk();

        $coach->update(['password' => 'new-secret-1']); // changed somewhere else
        $this->app['auth']->forgetGuards();

        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest('web');
    }

    public function test_guests_cannot_change_a_password(): void
    {
        $this->put('/dashboard/password', [])->assertRedirect('/login');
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
            ->put("/dashboard/users/{$admin->id}", ['name' => $admin->name, 'username' => $admin->username, 'role' => $role, 'coach' => $coach]);

        $save('admin', 'puch')->assertSessionHasNoErrors();
        $this->assertSame('puch', $admin->refresh()->coach->slug);
        $this->assertSame('admin', $admin->role);
        $this->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page->where('auth.user.coach.slug', 'puch'));

        $save('admin', null)->assertSessionHasNoErrors();
        $this->assertNull($admin->refresh()->coach_id);
    }

    public function test_a_coach_account_and_its_profile_are_made_together(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $account = ['name' => 'Sokha', 'username' => 'sokha', 'password' => 'password123', 'role' => 'coach'];

        $this->post('/dashboard/users', $account)->assertRedirect('/dashboard/coaches/sokha/profile');
        $user = User::firstWhere('username', 'sokha');
        $this->assertSame(['sokha', 'Sokha', 'Swimming coach'], [$user->coach->slug, $user->coach->name, $user->coach->role]);

        // saving again keeps the profile, and a new name is used for both
        $this->put("/dashboard/users/{$user->id}", ['name' => 'Sokha Chan', 'username' => 'sokha', 'role' => 'coach'])->assertSessionHasNoErrors();
        $this->assertSame(['Sokha Chan', 'sokha'], [$user->coach->refresh()->name, $user->refresh()->coach->slug]);
        $this->post('/dashboard/coaches/sokha/profile', ['name' => 'Sokha C', 'role' => 'Swimming coach'])->assertSessionHasNoErrors();
        $this->assertSame('Sokha C', $user->refresh()->name);

        // a name that is taken makes no half account
        $this->post('/dashboard/users', [...$account, 'name' => 'Dara'])->assertSessionHasErrors('username');
        $this->assertDatabaseMissing('coaches', ['name' => 'Dara']);
    }

    public function test_a_coach_without_a_login_is_listed_and_can_get_one(): void
    {
        $this->coachUser('puch');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $row = fn (string $slug) => collect($this->get('/dashboard/users')->inertiaProps('users'))->where('coach.slug', $slug)->sole();
        $account = ['name' => 'Imra', 'username' => 'imra', 'password' => 'password123', 'role' => 'coach'];
        $count = Coach::count();

        $this->assertNull($row('imra')['id']);
        $this->assertNotNull($row('puch')['id']);
        $this->post('/dashboard/users', $account)->assertSessionHasErrors('name'); // not a second Imra
        $this->post('/dashboard/users', [...$account, 'coach' => 'puch'])->assertSessionHasErrors('coach');
        $this->post('/dashboard/users', [...$account, 'coach' => 'imra'])->assertSessionHasNoErrors();
        $this->assertSame('imra', $row('imra')['username']);
        $this->assertSame($count, Coach::count());
        $this->get('/dashboard/coaches')->assertRedirect('/dashboard/users');
    }

    public function test_an_admin_can_get_a_new_coach_profile(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/dashboard/users', ['name' => 'Second Boss', 'username' => 'boss2', 'password' => 'password123', 'role' => 'admin', 'coach' => '+new'])
            ->assertRedirect('/dashboard/coaches/second-boss/profile');
        $this->assertSame('admin', Coach::firstWhere('slug', 'second-boss')->user->role);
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

        $this->post('/login', ['username' => $coach->username, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($coach);
    }

    public function test_wrong_password_is_refused(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/login', ['username' => $admin->username, 'password' => 'not-the-password'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_admin_logs_in_with_the_same_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/login', ['username' => $admin->username, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_user_can_log_in_with_username(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'username' => 'boss']);

        $this->post('/login', ['username' => 'boss', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_staff_accounts_need_a_username_and_no_email(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $account = ['name' => 'New Admin', 'password' => 'password123', 'role' => 'admin'];

        $this->post('/dashboard/users', $account)->assertSessionHasErrors('username');
        foreach (['newadmin', 'second_admin'] as $username) {
            $this->post('/dashboard/users', [...$account, 'username' => $username])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('users', ['username' => $username, 'email' => null]);
        }
        $this->post('/logout');
        $this->post('/login', ['username' => 'newadmin', 'password' => 'password123'])->assertRedirect('/dashboard');
    }

    public function test_a_disabled_staff_account_is_signed_out_until_it_is_enabled(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coach = $this->coachUser('puch');
        $url = "/dashboard/users/{$coach->id}/status";
        $login = fn (string $password = 'password') => $this->post('/login', ['username' => $coach->username, 'password' => $password]);

        $this->actingAs($coach)->put("/dashboard/users/{$admin->id}/status", ['disabled' => true])->assertForbidden();
        $this->post('/logout');
        $login()->assertRedirect('/dashboard');
        $coach->refresh()->update(['disabled_at' => now()]);
        $this->app['auth']->forgetGuards();
        $this->get('/dashboard')->assertRedirect('/login');
        $coach->update(['disabled_at' => null]);

        $this->actingAs($admin)->put($url, ['disabled' => true])->assertSessionHas('success', $coach->name.' is disabled and can no longer log in.');
        $this->get('/dashboard/users')->assertInertia(fn ($page) => $page->where('users', fn ($users) => $users->firstWhere('id', $coach->id)['isDisabled'] === true));
        $this->put("/dashboard/users/{$admin->id}/status", ['disabled' => true])->assertSessionHasErrors('user');
        $this->assertNull($admin->refresh()->disabled_at);
        $this->delete("/dashboard/users/{$coach->id}")->assertMethodNotAllowed();
        $this->post('/logout');
        $login()->assertSessionHasErrors(['username' => 'This account is disabled. Please ask an admin.']);
        $login('wrong')->assertSessionHasErrors(['username' => 'These details do not match our records.']);
        $this->assertGuest();

        $this->actingAs($admin)->put($url, ['disabled' => false])->assertSessionHasNoErrors();
        $this->post('/logout');
        $login()->assertRedirect('/dashboard');
    }

    public function test_wrong_username_is_refused(): void
    {
        User::factory()->create(['role' => 'admin', 'username' => 'boss']);

        $this->post('/login', ['username' => 'nobody', 'password' => 'password'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }
}
