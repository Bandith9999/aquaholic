<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\LessonType;
use App\Models\Swimmer;
use App\Models\User;
use App\Support\CambodianPhone;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomerPhoneLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        config(['inertia.ssr.enabled' => false]);
    }

    #[DataProvider('phones')]
    public function test_only_cambodian_mobile_numbers_are_accepted(string $text, ?string $phone): void
    {
        $this->assertSame($phone, CambodianPhone::normalize($text));
    }

    /** @return array<string, array{string, ?string}> */
    public static function phones(): array
    {
        return [
            'plain' => ['012345678', '012345678'],
            'spaces' => ['012 345 678', '012345678'],
            'dashes' => ['096-123-4567', '0961234567'],
            'country code' => ['+855 12 345 678', '012345678'],
            'country code and zero' => ['+855 (0)12 345 678', '012345678'],
            'without zero' => ['12345678', '012345678'],
            'Khmer digits' => ['០១២ ៣៤៥ ៦៧៨', '012345678'],
            'too short' => ['012 345', null],
            'too long' => ['012 345 678 90', null],
            'Smart 096 needs ten digits' => ['096 123 456', null],
            'unknown prefix' => ['020 345 678', null],
            'Thai number' => ['+66 81 234 5678', null],
            'Telegram name' => ['@dara', null],
            'letters' => ['012 abc 678', null],
            'empty' => ['', null],
        ];
    }

    public function test_a_new_parent_must_add_a_phone_number_and_password_first(): void
    {
        $customer = Customer::factory()->notSetUp()->create();
        $this->actingAs($customer, 'customer');

        foreach (['/', '/account', '/account/swimmers', '/pricing', '/book'] as $url) {
            $this->get($url)->assertRedirect('/account/setup');
        }
        $this->postJson('/bookings', [])->assertUnauthorized();
        $this->postJson('/enquiries', [])->assertUnauthorized();
        $this->assertSame(0, Booking::count());
        $this->get('/account/setup')->assertInertia(fn (AssertableInertia $page) => $page->component('account-setup')->where('account.customer.isSetUp', false));

        $this->post('/account/setup', ['phone' => '+855 12 345 678', 'password' => 'swim-fast-1', 'password_confirmation' => 'swim-fast-1'])
            ->assertSessionHasNoErrors()->assertRedirect('/book'); // the page they wanted

        $customer->refresh();
        $this->assertSame(['012345678', '012345678'], [$customer->phone, $customer->contact]);
        $this->assertTrue(Hash::check('swim-fast-1', $customer->password));
        $this->get('/account')->assertOk()->assertDontSee($customer->password);
        $this->get('/account/setup')->assertRedirect('/account');

        // it is only for the first time
        $this->post('/account/setup', ['phone' => '098765432', 'password' => 'other-one-1', 'password_confirmation' => 'other-one-1'])->assertRedirect('/account');
        $this->assertSame('012345678', $customer->refresh()->phone);
    }

    public function test_setup_refuses_bad_and_used_numbers_and_passwords(): void
    {
        Customer::factory()->create(['phone' => '012345678']);
        $customer = Customer::factory()->notSetUp()->create();
        $setup = fn (array $data) => $this->actingAs($customer, 'customer')->post('/account/setup',
            ['phone' => '011222333', 'password' => 'swim-fast-1', 'password_confirmation' => 'swim-fast-1', ...$data]);

        $setup(['phone' => '020 345 678'])->assertSessionHasErrors(['phone' => 'Enter a Cambodian mobile number, for example 012 345 678.']);
        $setup(['phone' => ''])->assertSessionHasErrors('phone');
        $setup(['phone' => ['012345678']])->assertSessionHasErrors('phone');
        $setup(['phone' => '+855 12 345 678'])->assertSessionHasErrors(['phone' => 'This phone number is already used by another account.']);
        $setup(['password_confirmation' => 'something-else'])->assertSessionHasErrors(['password' => 'The two passwords do not match.']);
        $setup(['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors(['password' => 'Use at least 8 characters, with letters and numbers.']);

        $this->assertFalse($customer->refresh()->isSetUp());
    }

    public function test_a_parent_who_signs_up_with_the_number_an_admin_added_owns_that_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $create = fn (array $data) => $this->actingAs($admin)->post('/dashboard/customers', ['name' => 'Dara', 'phone' => '+855 12 345 678', ...$data]);
        $create(['phone' => '020 345 678'])->assertSessionHasErrors('phone');
        $create(['name' => ''])->assertSessionHasErrors('name');
        $create([])->assertSessionHasNoErrors();
        $added = Customer::sole();
        $this->assertSame(['012345678', null, null], [$added->phone, $added->provider, $added->email]);
        $create([])->assertSessionHasErrors(['phone' => 'This phone number is already used by another account.']);

        // the number can be corrected until the parent signs up
        $this->put("/dashboard/customers/{$added->id}", ['name' => 'Dara Sok', 'phone' => '012 345 679'])->assertSessionHasNoErrors();
        $this->put("/dashboard/customers/{$added->id}", ['name' => 'Dara Sok', 'phone' => '012 345 678'])->assertSessionHasNoErrors();
        $this->get('/dashboard/customers')->assertInertia(fn (AssertableInertia $page) => $page->where('customers.data.0.isUnclaimed', true));
        $child = Swimmer::factory()->for($added)->create(['is_owner' => false]);
        $lesson = $this->lessonFor($added, $child);
        $this->post('/logout');

        // nobody logs in to it before that
        $this->post('/login', ['username' => '012345678', 'password' => 'anything'])->assertSessionHasErrors('username');

        $signedUp = Customer::factory()->notSetUp()->create(['name' => 'Sok Dara', 'provider_id' => 'g-1', 'email' => 'dara@example.com']);
        $setup = ['phone' => '012 345 678', 'password' => 'swim-fast-1', 'password_confirmation' => 'swim-fast-1'];
        $this->actingAs($signedUp, 'customer')->post('/account/setup', $setup)->assertSessionHasNoErrors()->assertRedirect('/account');

        $this->assertModelMissing($signedUp);
        $added->refresh();
        $this->assertSame(['google', 'g-1', 'Sok Dara', 'dara@example.com', '012345678'], [$added->provider, $added->provider_id, $added->name, $added->email, $added->phone]);
        $this->assertTrue($added->isSetUp());
        $this->assertAuthenticatedAs($added, 'customer');
        $this->get('/account')->assertInertia(fn (AssertableInertia $page) => $page->has('bookings', 1)->where('bookings.0.ref', $lesson->ref));
        $this->assertSame('Parent signed up', $admin->notifications()->sole()->data['title']);

        // now it belongs to a parent: nobody else can use the number, and admins no longer change it
        $other = Customer::factory()->notSetUp()->create();
        $this->actingAs($other, 'customer')->post('/account/setup', $setup)->assertSessionHasErrors(['phone' => 'This phone number is already used by another account.']);
        app('auth')->shouldUse('web');
        $this->actingAs($admin)->put("/dashboard/customers/{$added->id}", ['name' => 'X', 'phone' => '011222333'])->assertForbidden();
    }

    public function test_what_a_parent_already_had_moves_to_the_account_an_admin_added(): void
    {
        $added = Customer::factory()->unclaimed()->create(['phone' => '012345678']);
        $owner = Swimmer::factory()->for($added)->create(['is_owner' => true, 'age' => null, 'notes' => 'Kept']);
        $old = Customer::factory()->notSetUp()->create(['contact' => '@dara']); // signed up before phone numbers were asked
        $sameOwner = Swimmer::factory()->for($old)->create(['is_owner' => true, 'age' => 30, 'notes' => 'Other']);
        $child = Swimmer::factory()->for($old)->create(['is_owner' => false]);
        $lesson = $this->lessonFor($old, $sameOwner);

        $this->actingAs($old, 'customer')->post('/account/setup', ['phone' => '012345678', 'password' => 'swim-fast-1', 'password_confirmation' => 'swim-fast-1'])->assertSessionHasNoErrors();

        $this->assertSame([$owner->id, $child->id], $added->swimmers()->orderBy('id')->pluck('id')->all());
        $this->assertSame([30, 'Kept'], [$owner->refresh()->age, $owner->notes]);
        $this->assertSame([$added->id, $owner->id], [$lesson->refresh()->customer_id, $lesson->swimmer_id]);
        $this->assertSame('@dara', $added->refresh()->contact);
    }

    public function test_a_disabled_account_or_a_changed_number_does_not_take_over_an_added_account(): void
    {
        $added = Customer::factory()->unclaimed()->create(['phone' => '012345678', 'disabled_at' => now()]);
        $setup = ['phone' => '012345678', 'password' => 'swim-fast-1', 'password_confirmation' => 'swim-fast-1'];
        $this->actingAs(Customer::factory()->notSetUp()->create(), 'customer')->post('/account/setup', $setup)->assertSessionHasErrors('phone');

        $added->update(['disabled_at' => null]);
        $this->actingAs(Customer::factory()->create(['password' => 'swim-fast-1']), 'customer')
            ->put('/account/phone', ['phone' => '012345678', 'current_password' => 'swim-fast-1'])->assertSessionHasErrors('phone');
        $this->assertTrue($added->refresh()->isUnclaimed());
    }

    public function test_only_admins_add_parent_accounts(): void
    {
        $this->post('/dashboard/customers', ['name' => 'Dara', 'phone' => '012345678'])->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => 'coach']))->post('/dashboard/customers', ['name' => 'Dara', 'phone' => '012345678'])->assertForbidden();
        $this->assertSame(0, Customer::count());
    }

    private function lessonFor(Customer $customer, Swimmer $swimmer): Booking
    {
        return Booking::create(['ref' => 'AQ-300115-ABC', 'lesson_type_id' => LessonType::value('id'), 'customer_id' => $customer->id, 'swimmer_id' => $swimmer->id,
            'date' => '2030-01-15', 'start_time' => '16:00', 'length' => 60, 'customer_name' => $customer->name, 'contact' => '012345678', 'status' => 'confirmed']);
    }

    public function test_a_telegram_name_stays_when_the_phone_number_is_added(): void
    {
        $customer = Customer::factory()->notSetUp()->create(['contact' => '@dara']);

        $this->actingAs($customer, 'customer')->post('/account/setup', ['phone' => '012345678', 'password' => 'swim-fast-1', 'password_confirmation' => 'swim-fast-1']);

        $this->assertSame(['012345678', '@dara'], [$customer->refresh()->phone, $customer->contact]);
    }

    public function test_parents_log_in_with_their_phone_number_and_never_reach_the_dashboard(): void
    {
        $customer = Customer::factory()->create(['phone' => '012345678', 'password' => 'swim-fast-1']);
        $login = fn (string $phone, string $password, ?string $next = null) => $this->post('/login', ['username' => $phone, 'password' => $password, 'next' => $next]);

        $login('012345678', 'wrong-one')->assertSessionHasErrors('username');
        $login('011222333', 'swim-fast-1')->assertSessionHasErrors('username');
        $this->assertGuest('customer');

        $login('+855 12 345 678', 'swim-fast-1')->assertSessionHasNoErrors()->assertRedirect('/account');
        $this->assertAuthenticatedAs($customer, 'customer');
        $this->assertGuest('web');
        $this->get('/account')->assertOk();
        $this->get('/dashboard')->assertRedirect('/login');

        $this->post('/sign-out');
        $login('012 345 678', 'swim-fast-1', '/book')->assertRedirect('/book');
        $this->post('/sign-out');
        $login('012 345 678', 'swim-fast-1', 'https://evil.example')->assertRedirect('/account');
    }

    public function test_accounts_without_a_password_or_disabled_cannot_log_in_by_phone(): void
    {
        $customer = Customer::factory()->create(['phone' => '012345678', 'password' => null]);
        $this->post('/login', ['username' => '012345678', 'password' => ' '])->assertSessionHasErrors();
        $this->post('/login', ['username' => '012345678', 'password' => 'anything'])->assertSessionHasErrors('username');

        $customer->update(['password' => 'swim-fast-1', 'disabled_at' => now()]);
        $this->post('/login', ['username' => '012345678', 'password' => 'swim-fast-1'])
            ->assertSessionHasErrors(['username' => 'This account is disabled. Please contact Aquaholic.']);
        $this->assertGuest('customer');
    }

    public function test_parents_change_their_password(): void
    {
        $customer = Customer::factory()->create(['password' => 'swim-fast-1']);
        $change = fn (array $data) => $this->from('/account')->put('/account/password', ['password' => 'swim-fast-2', 'password_confirmation' => 'swim-fast-2', ...$data]);
        $change([])->assertRedirect(); // signed out
        $this->assertTrue(Hash::check('swim-fast-1', $customer->refresh()->password));

        $this->actingAs($customer, 'customer');
        $change([])->assertSessionHasErrors('current_password');
        $change(['current_password' => 'wrong-one'])->assertSessionHasErrors('current_password');
        $change(['current_password' => 'swim-fast-1'])->assertSessionHasNoErrors()->assertRedirect('/account');
        $this->assertTrue(Hash::check('swim-fast-2', $customer->refresh()->password));
        $this->get('/account')->assertOk();

        // forgotten: signing in with Google is enough
        $this->withSession(['customer_provider' => 'google']);
        $change(['password' => 'swim-fast-3', 'password_confirmation' => 'swim-fast-3'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('swim-fast-3', $customer->refresh()->password));
    }

    public function test_parents_change_their_phone_number(): void
    {
        Customer::factory()->create(['phone' => '011222333']);
        $customer = Customer::factory()->create(['phone' => '012345678', 'contact' => '012345678', 'password' => 'swim-fast-1']);
        $change = fn (array $data) => $this->from('/account')->put('/account/phone', ['phone' => '+855 96 123 4567', 'current_password' => 'swim-fast-1', ...$data]);
        $change([])->assertRedirect(); // signed out
        $this->assertSame('012345678', $customer->refresh()->phone);

        $this->actingAs($customer, 'customer');
        $change(['current_password' => 'wrong-one'])->assertSessionHasErrors('current_password');
        $change(['phone' => '020 345 678'])->assertSessionHasErrors('phone');
        $change(['phone' => '011 222 333'])->assertSessionHasErrors(['phone' => 'This phone number is already used by another account.']);
        $this->assertSame('012345678', $customer->refresh()->phone);
        $change(['phone' => '012 345 678'])->assertSessionHasNoErrors(); // their own number is fine
        $change([])->assertSessionHasNoErrors()->assertRedirect('/account');
        $this->assertSame(['0961234567', '0961234567'], [$customer->refresh()->phone, $customer->contact]);

        // only the new number logs in
        $this->post('/sign-out');
        $this->post('/login', ['username' => '012345678', 'password' => 'swim-fast-1'])->assertSessionHasErrors('username');
        $this->post('/login', ['username' => '0961234567', 'password' => 'swim-fast-1'])->assertRedirect('/account');

        // after signing in with Google the password is not asked
        $this->travel(2)->minutes(); // see SecurityLimitTest
        $this->withSession(['customer_provider' => 'google']);
        $change(['phone' => '012345678', 'current_password' => ''])->assertSessionHasNoErrors();
        $this->assertSame('012345678', $customer->refresh()->phone);
    }

    public function test_admins_see_and_find_the_phone_number(): void
    {
        Customer::factory()->create(['phone' => '012345678', 'contact' => '@dara']);
        Customer::factory()->create();

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/dashboard/customers?search='.urlencode('+855 12 345'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('customers.data', 1)->where('customers.data.0.phone', '012345678')->missing('customers.data.0.password'));
    }
}
