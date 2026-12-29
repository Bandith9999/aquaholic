<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SecurityLimitTest extends TestCase
{
    use RefreshDatabase;

    private const WAIT = 'Please wait a minute and try again.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
    }

    private function fromAddress(string $ip): static
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip]);
    }

    public function test_one_address_cannot_flood_the_website(): void
    {
        for ($i = 0; $i < 300; $i++) {
            $this->get('/up');
        }

        $this->get('/')->assertTooManyRequests();
        $this->fromAddress('10.0.0.2')->get('/')->assertOk();
        $this->travel(61)->seconds();
        $this->fromAddress('127.0.0.1')->get('/')->assertOk();
    }

    public function test_one_address_cannot_flood_the_forms(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->post('/nothing-here');
        }

        $this->postJson('/enquiries', ['message' => 'Hello'])->assertTooManyRequests();
        $this->get('/')->assertOk(); // looking around still works
    }

    public function test_telegram_is_not_limited(): void
    {
        for ($i = 0; $i < 65; $i++) {
            $this->post('/telegram/webhook')->assertForbidden();
        }
    }

    public function test_passwords_cannot_be_guessed(): void
    {
        $customer = Customer::factory()->create(['phone' => '012345678', 'password' => 'swim-fast-1']);
        $login = fn (string $phone, string $password = 'wrong') => $this->post('/login', ['username' => $phone, 'password' => $password]);

        foreach (['012345678', '012 345 678', '+855 12 345 678', '85512345678', '012-345-678'] as $phone) {
            $login($phone)->assertSessionHasErrors(['username' => 'These details do not match our records.']);
        }
        $login('012345678', 'swim-fast-1')->assertSessionHasErrors(['username' => self::WAIT]);
        $this->assertGuest('customer');

        $this->travel(61)->seconds();
        $login('012345678', 'swim-fast-1')->assertRedirect('/account');
        $this->assertAuthenticatedAs($customer, 'customer');
    }

    public function test_one_account_cannot_be_guessed_from_many_addresses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        for ($i = 1; $i <= 30; $i++) {
            $this->fromAddress('10.0.0.'.$i)->post('/login', ['username' => $admin->username, 'password' => 'wrong']);
        }

        $this->fromAddress('10.0.1.1')->post('/login', ['username' => strtoupper($admin->username), 'password' => 'password'])
            ->assertSessionHasErrors(['username' => 'Too many tries. Please try again in an hour.']);
        $this->assertGuest('web');
    }

    public function test_changing_the_password_and_phone_number_is_limited_for_each_account(): void
    {
        $customer = Customer::factory()->create(['phone' => '012345678', 'password' => 'swim-fast-1']);
        $this->actingAs($customer, 'customer');
        $password = fn (string $current) => $this->fromAddress('10.0.0.'.random_int(1, 250))
            ->put('/account/password', ['current_password' => $current, 'password' => 'swim-fast-2', 'password_confirmation' => 'swim-fast-2']);
        $phone = fn () => $this->put('/account/phone', ['phone' => '012345678', 'current_password' => 'wrong']);

        for ($i = 0; $i < 5; $i++) {
            $password('wrong')->assertSessionHasErrors(['current_password' => 'This is not your current password.']);
            $phone()->assertSessionHasErrors('current_password');
        }
        $password('swim-fast-1')->assertSessionHasErrors(['current_password' => self::WAIT]);
        $phone()->assertSessionHasErrors(['phone' => self::WAIT]);

        $this->travel(61)->seconds();
        for ($i = 0; $i < 5; $i++) {
            $phone();
        }
        $this->travel(61)->seconds();
        $phone()->assertSessionHasErrors(['phone' => 'Too many tries. Please try again tomorrow.']);
        $password('swim-fast-1')->assertSessionHasNoErrors();
    }

    public function test_receipts_are_limited_for_each_parent(): void
    {
        $this->actingAs(Customer::factory()->create(), 'customer');
        $send = fn () => $this->postJson('/bookings/AQ-1/receipt');

        for ($i = 0; $i < 20; $i++) {
            $send()->assertNotFound();
            $this->travel(20)->seconds();
        }
        $send()->assertTooManyRequests()->assertJsonPath('errors.receipt.0', 'Too many tries. Please try again tomorrow.');

        $this->actingAs(Customer::factory()->create(), 'customer');
        $send()->assertNotFound(); // someone else is not stopped
    }

    public function test_new_passwords_need_letters_and_numbers(): void
    {
        $this->actingAs(Customer::factory()->create(['password' => 'swim-fast-1']), 'customer');
        foreach (['short1', 'only-letters', '1234567890'] as $weak) {
            $this->put('/account/password', ['current_password' => 'swim-fast-1', 'password' => $weak, 'password_confirmation' => $weak])
                ->assertSessionHasErrors(['password' => 'Use at least 8 characters, with letters and numbers.']);
        }
    }

    public function test_a_changed_password_signs_out_the_other_devices_of_a_parent(): void
    {
        $customer = Customer::factory()->create(['phone' => '012345678', 'password' => 'swim-fast-1']);
        $this->post('/login', ['username' => '012345678', 'password' => 'swim-fast-1'])->assertRedirect('/account');
        $this->put('/account/password', ['current_password' => 'swim-fast-1', 'password' => 'swim-fast-2', 'password_confirmation' => 'swim-fast-2'])->assertSessionHasNoErrors();
        Auth::forgetGuards();
        $this->get('/account')->assertOk();
        $this->assertAuthenticated('customer'); // this device stays

        $customer->refresh()->update(['password' => 'swim-fast-3']); // on another device
        Auth::forgetGuards();
        $this->get('/account');
        $this->assertGuest('customer');
    }

    public function test_pages_have_security_headers(): void
    {
        $this->get('https://localhost/')->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }
}
