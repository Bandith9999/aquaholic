<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\LessonType;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    private const ISSUERS = ['google' => 'https://accounts.google.com', 'telegram' => 'https://oauth.telegram.org'];

    /** The ID token the provider sends back. */
    private string $idToken = '';

    /** Set when the provider refuses the code instead. */
    private ?string $refusal = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        config(['inertia.ssr.enabled' => false]); // it calls the Vite dev server when that is running
        Http::preventStrayRequests();
        Http::fake(fn () => Http::response($this->refusal ? ['error' => $this->refusal] : ['id_token' => $this->idToken]));
        foreach (array_keys(self::ISSUERS) as $provider) {
            config(["services.$provider" => ['client_id' => '12345', 'client_secret' => 'secret']]);
        }
    }

    /**
     * Go to the provider and come back with these details.
     *
     * @param  array<string, mixed>  $claims
     */
    private function signInWith(string $provider, array $claims = [], ?string $next = null): TestResponse
    {
        $body = json_encode(['iss' => self::ISSUERS[$provider], 'aud' => '12345', 'exp' => now()->addHour()->timestamp, 'sub' => '777', 'name' => 'Dara', ...$claims]);
        $this->idToken = 'x.'.rtrim(strtr(base64_encode($body), '+/', '-_'), '=').'.x';
        parse_str(parse_url($this->get("/sign-in/$provider".($next ? '?next='.urlencode($next) : ''))->headers->get('Location'), PHP_URL_QUERY), $sent);

        return $this->get("/auth/$provider/callback?".http_build_query(['code' => 'abc', 'state' => $sent['state']]));
    }

    public function test_google_sign_up_creates_one_account_and_signs_in_again(): void
    {
        $this->signInWith('google', ['email' => 'dara@example.com', 'email_verified' => true])->assertRedirect('/account');
        $this->assertAuthenticated('customer');
        $this->assertGuest('web');
        $this->get('/account')->assertRedirect('/account/setup'); // signed in; the phone number and password come next
        $this->post('/sign-out')->assertRedirect('/');
        $this->assertGuest('customer');
        $this->get('/account')->assertRedirect('/sign-in');

        $this->signInWith('google', ['name' => 'Dara Sok'])->assertRedirect('/account');

        $this->assertSame(['Dara Sok'], Customer::pluck('name')->all());
        Http::assertSent(fn (Request $request) => $request->url() === 'https://oauth2.googleapis.com/token'
            && $request['code'] === 'abc' && strlen($request['code_verifier']) === 64 && $request->hasHeader('Authorization'));
    }

    public function test_swimmers_stay_signed_in_after_the_session_ends(): void
    {
        $cookie = collect($this->signInWith('google')->headers->getCookies())->first(fn ($c) => str_starts_with($c->getName(), 'remember_customer'));

        $this->flushSession();
        app('auth')->forgetGuards();
        $this->get('/account')->assertRedirect('/sign-in');
        app('auth')->forgetGuards();
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())->get('/account')->assertRedirect('/account/setup');
    }

    public function test_telegram_sign_up_keeps_the_username_as_contact(): void
    {
        $this->signInWith('telegram', ['aud' => 12345, 'preferred_username' => 'dara_swims'])->assertRedirect('/account');

        $customer = Customer::sole();
        $this->assertSame(['telegram', '777', '@dara_swims', null], [$customer->provider, $customer->provider_id, $customer->contact, $customer->email]);
    }

    #[TestWith(['admin'])]
    #[TestWith(['coach'])]
    public function test_staff_who_connected_their_telegram_log_in_with_it(string $role): void
    {
        $staff = User::factory()->create(['role' => $role, 'telegram_chat_id' => 987654321, 'telegram_stopped' => true]);

        $this->signInWith('telegram', ['id' => 987654321])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($staff, 'web');
        $this->assertGuest('customer');
        $this->assertSame(0, Customer::count());
        $this->get('/dashboard')->assertOk();
        $this->get('/auth/telegram/callback?code=abc&state=used')->assertRedirect('/dashboard')->assertSessionHasNoErrors(); // reloaded
    }

    public function test_only_the_connected_telegram_opens_a_staff_account(): void
    {
        $staff = User::factory()->create(['role' => 'admin', 'telegram_chat_id' => 987654321, 'telegram_username' => 'boss']);
        User::factory()->create(['role' => 'admin']); // not connected

        // the same name or "sub", another person or no id
        $this->signInWith('telegram', ['id' => 111, 'sub' => '987654321', 'preferred_username' => 'boss'])->assertRedirect('/account');
        $this->assertGuest('web');
        $this->post('/sign-out');
        $this->signInWith('telegram', ['preferred_username' => 'boss'])->assertRedirect('/account');
        $this->assertGuest('web');
        $this->post('/sign-out');
        $this->signInWith('google', ['id' => 987654321])->assertRedirect('/account');
        $this->assertGuest('web');
        $this->post('/sign-out');

        $staff->update(['disabled_at' => now()]);
        $this->signInWith('telegram', ['id' => 987654321])->assertRedirect('/sign-in')->assertSessionHasErrors(['sign_in' => 'This account is disabled. Please ask an admin.']);
        $this->assertGuest('web');
    }

    public function test_staff_are_never_signed_in_as_a_parent(): void
    {
        $staff = User::factory()->create(['role' => 'coach', 'telegram_chat_id' => 987654321]);
        Customer::factory()->create(['provider' => 'telegram', 'provider_id' => '777']); // made with the same Telegram before

        $this->signInWith('telegram', ['id' => 987654321], '/book')->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($staff, 'web');
        $this->assertGuest('customer');
        $this->get('/sign-in?next=/book')->assertRedirect('/dashboard');
    }

    /** @param  array<string, mixed>  $claims */
    #[DataProvider('badTokens')]
    public function test_a_token_that_is_not_for_us_is_refused(array $claims): void
    {
        $this->signInWith('google', $claims)->assertRedirect('/sign-in')->assertSessionHasErrors('sign_in');

        $this->assertGuest('customer');
        $this->assertSame(0, Customer::count());
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function badTokens(): array
    {
        return [
            'another issuer' => [['iss' => 'https://evil.example']],
            'another app' => [['aud' => '999']],
            'expired' => [['exp' => 1000]],
            'no id' => [['sub' => '']],
        ];
    }

    public function test_sign_in_moves_to_the_registered_address_first(): void
    {
        config(['app.url' => 'http://localhost:8000']);

        $this->get('http://127.0.0.1:8000/sign-in/google')->assertRedirect('http://localhost:8000/sign-in/google');
        $this->assertStringStartsWith(
            'https://accounts.google.com/',
            $this->get('http://localhost:8000/sign-in/google')->headers->get('Location'),
        );
    }

    public function test_a_callback_that_was_not_started_here_is_refused(): void
    {
        $this->get('/auth/google/callback?code=abc&state=made-up')->assertSessionHasErrors('sign_in');
        $this->get('/sign-in/google');
        $this->get('/auth/google/callback?code=abc&state=made-up')->assertSessionHasErrors('sign_in');
        $this->get('/sign-in/telegram');
        $this->get('/auth/telegram/callback?error=access_denied')->assertRedirect('/sign-in');

        $this->assertGuest('customer');
        Http::assertNothingSent();
    }

    /** @param  array<string, mixed>  $claims */
    #[DataProvider('telegramPhones')]
    public function test_telegram_parents_who_share_their_number_skip_the_setup_page(array $claims, ?string $phone): void
    {
        $lesson = Booking::create(['ref' => 'A', 'lesson_type_id' => LessonType::value('id'), 'date' => '2030-01-15', 'start_time' => '15:00', 'length' => 30,
            'customer_name' => 'Dara', 'contact' => '012 345 678', 'status' => 'confirmed']);
        $this->signInWith('telegram', ['preferred_username' => 'dara_swims', ...$claims], '/book')->assertRedirect('/book');

        $customer = Customer::sole();
        $this->assertSame([$phone, null, '@dara_swims'], [$customer->phone, $customer->password, $customer->contact]);
        $this->assertSame($phone ? $customer->id : null, $lesson->refresh()->customer_id);
        $phone ? $this->get('/account')->assertOk() : $this->get('/account')->assertRedirect('/account/setup');
    }

    public function test_a_shared_telegram_number_opens_the_account_an_admin_added(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $added = Customer::factory()->unclaimed()->create(['phone' => '012345678']);

        $this->signInWith('telegram', ['phone_number' => '85512345678'])->assertRedirect('/account');

        $this->assertSame([$added->id, 'telegram', '777'], [Customer::sole()->id, $added->refresh()->provider, $added->provider_id]);
        $this->assertAuthenticatedAs($added, 'customer');
        $this->get('/account')->assertOk();
        $this->assertSame('Parent signed up', $admin->notifications()->sole()->data['title']);
    }

    public function test_a_shared_telegram_number_of_another_parent_is_not_taken_over(): void
    {
        $other = Customer::factory()->create(['phone' => '012345678']);

        $this->signInWith('telegram', ['phone_number' => '85512345678']);

        $this->assertNull(Customer::firstWhere('provider', 'telegram')->phone);
        $this->assertSame('google', $other->refresh()->provider);
        $this->get('/account')->assertRedirect('/account/setup');
        $this->post('/account/setup', ['phone' => '012345678', 'password' => 'swim-fast-1', 'password_confirmation' => 'swim-fast-1'])
            ->assertSessionHasErrors(['phone' => 'This phone number is already used by another account.']);
    }

    public function test_signing_in_with_telegram_again_keeps_a_changed_number(): void
    {
        $customer = Customer::factory()->create(['provider' => 'telegram', 'provider_id' => '777', 'phone' => '011222333']);

        $this->signInWith('telegram', ['phone_number' => '85512345678'])->assertRedirect('/account');

        $this->assertSame('011222333', $customer->refresh()->phone);
    }

    public function test_telegram_parents_without_a_password_can_set_one_and_then_log_in_by_phone(): void
    {
        $customer = Customer::factory()->create(['provider' => 'telegram', 'phone' => '012345678', 'password' => null]);
        $this->post('/login', ['username' => '012345678', 'password' => 'swim-fast-1'])->assertSessionHasErrors('username');

        // kept signed in from an earlier day: there is no old password to ask for
        $this->actingAs($customer, 'customer')->get('/account')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('account.customer.isSetUp', true)->where('account.customer.asksOldPassword', false));
        $this->put('/account/password', ['password' => 'swim-fast-1', 'password_confirmation' => 'swim-fast-1'])->assertSessionHasNoErrors();
        $this->put('/account/password', ['password' => 'swim-fast-2', 'password_confirmation' => 'swim-fast-2'])->assertSessionHasErrors('current_password');

        $this->post('/sign-out');
        $this->post('/login', ['username' => '012345678', 'password' => 'swim-fast-1'])->assertRedirect('/account');
    }

    /** @return array<string, array{array<string, mixed>, ?string}> */
    public static function telegramPhones(): array
    {
        return [
            'with plus' => [['phone_number' => '+85512345678'], '012345678'],
            'without plus' => [['phone_number' => '85512345678'], '012345678'],
            'another country' => [['phone_number' => '+66812345678'], null],
            'not shared' => [[], null],
            'not verified' => [['phone_number' => '85512345678', 'phone_number_verified' => false], null],
        ];
    }

    public function test_a_refusal_by_telegram_is_logged_with_its_reason(): void
    {
        Exceptions::fake();
        $this->refusal = 'invalid_client';

        $this->signInWith('telegram')->assertRedirect('/sign-in')->assertSessionHasErrors('sign_in');
        $this->assertGuest('customer');
        Exceptions::assertReported(fn (RuntimeException $e) => $e->getMessage() === 'telegram refused the sign-in: invalid_client');
    }

    public function test_opening_the_callback_directly_shows_the_sign_in_page_without_an_error(): void
    {
        Exceptions::fake();

        $this->get('/auth/google/callback')->assertRedirect('/sign-in')->assertSessionHasNoErrors();
        Exceptions::assertNothingReported();
    }

    public function test_reloading_the_callback_after_signing_in_keeps_the_parent_signed_in(): void
    {
        Exceptions::fake();
        $this->signInWith('google');

        $this->get('/auth/google/callback?code=abc&state=used')->assertRedirect('/account')->assertSessionHasNoErrors();
        $this->assertAuthenticated('customer');
        Exceptions::assertNothingReported();
    }

    public function test_the_google_picture_is_saved_and_kept_up_to_date(): void
    {
        $this->signInWith('google', ['picture' => 'https://lh3.googleusercontent.com/a/one']);
        $this->assertSame('https://lh3.googleusercontent.com/a/one', Customer::sole()->photo);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/dashboard/customers')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('customers.data.0.photo', 'https://lh3.googleusercontent.com/a/one'));

        $this->signInWith('google', ['picture' => 'javascript:alert(1)']);
        $this->assertNull(Customer::sole()->photo);
    }

    public function test_only_providers_with_keys_are_offered(): void
    {
        config(['services.telegram.client_secret' => null]);

        $this->get('/sign-in')->assertInertia(fn (AssertableInertia $page) => $page->component('sign-in')->where('account.providers', ['google']));
        $this->get('/sign-in/telegram')->assertNotFound();
        $this->get('/sign-in/facebook')->assertNotFound();
    }

    public function test_parents_and_staff_share_one_sign_in_page(): void
    {
        foreach (['/sign-in', '/login'] as $url) {
            $this->get($url)->assertInertia(fn (AssertableInertia $page) => $page->component('sign-in')->has('account.providers'));
        }

        // someone signed in as a parent can still log in as staff
        $this->actingAs(Customer::factory()->create(), 'customer');
        app('auth')->shouldUse('web');
        $this->get('/sign-in')->assertRedirect('/account');
        $this->get('/login')->assertInertia(fn (AssertableInertia $page) => $page->component('sign-in'));
    }

    public function test_signed_in_staff_go_to_the_dashboard_also_when_they_came_to_book(): void
    {
        foreach (['admin', 'coach'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]), 'web');
            $this->get('/sign-in')->assertRedirect('/dashboard');
            $this->get('/sign-in?next=/book')->assertRedirect('/dashboard');
        }
    }

    public function test_swimmers_cannot_open_the_dashboard(): void
    {
        $this->actingAs(Customer::factory()->create(), 'customer');
        app('auth')->shouldUse('web');

        foreach (['/dashboard', '/dashboard/users', '/dashboard/calendar'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_visitors_can_look_but_must_sign_in_to_send_anything(): void
    {
        $this->travelTo('2030-01-10');
        $booking = ['ref' => 'AQ-300115-ABC', 'lesson_type' => 'private', 'length' => 60, 'date' => '2030-01-15', 'start' => '16:00', 'coach' => 'puch',
            'name' => 'Dara', 'swimmer_name' => 'Dara', 'contact' => '012345678'];

        foreach (['/', '/coaches', '/pricing', '/book', '/contact'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->postJson('/bookings', $booking)->assertUnauthorized();
        $this->postJson('/enquiries', ['message' => 'Which day is best?'])->assertUnauthorized();
        $this->post('/enquiries', ['message' => 'Which day is best?'])->assertRedirect();
        $this->assertSame([0, 0], [Booking::count(), Enquiry::count()]);

        $this->actingAs(Customer::factory()->create(), 'customer');
        $this->postJson('/bookings', $booking)->assertCreated();
        $this->postJson('/enquiries', ['message' => 'Which day is best?'])->assertCreated();
    }

    public function test_signing_in_goes_back_to_the_page_that_asked_for_it(): void
    {
        $this->get('/sign-in?next=/book')->assertInertia(fn (AssertableInertia $page) => $page->where('next', '/book'));
        $this->get('/sign-in?next=https://evil.example')->assertInertia(fn (AssertableInertia $page) => $page->where('next', null));

        $this->signInWith('google', next: '/book')->assertRedirect('/book');
        $this->get('/sign-in?next=/contact')->assertRedirect('/contact');
        $this->post('/sign-out');
        $this->signInWith('google', next: 'https://evil.example')->assertRedirect('/account');
    }

    public function test_a_signed_in_booking_shows_only_on_that_swimmers_page(): void
    {
        [$dara, $sokha] = Customer::factory()->count(2)->create();
        $this->travelTo('2030-01-10');
        $request = ['ref' => 'AQ-300115-ABC', 'lesson_type' => 'private', 'length' => 60, 'date' => '2030-01-15', 'start' => '16:00', 'coach' => 'puch',
            'name' => 'Dara', 'swimmer_name' => 'Dara', 'contact' => '012345678'];

        $this->actingAs($dara, 'customer')->postJson('/bookings', $request)->assertCreated();
        $this->assertSame('012345678', $dara->refresh()->contact);
        $this->get('/account')->assertInertia(fn (AssertableInertia $page) => $page->component('account')
            ->has('bookings', 1)->where('bookings.0.ref', 'AQ-300115-ABC')->missing('bookings.0.reportNote')
            ->where('auth.user', null));
        $this->actingAs($sokha, 'customer')->get('/account')->assertInertia(fn (AssertableInertia $page) => $page->has('bookings', 0));
    }

    public function test_signing_out_keeps_a_staff_login_in_the_same_browser(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->signInWith('google');

        $this->post('/sign-out');

        $this->assertGuest('customer');
        $this->assertAuthenticated('web');
    }

    public function test_admin_disables_and_enables_an_account(): void
    {
        $this->signInWith('google');
        $customer = Customer::sole();
        $booking = Booking::create(['ref' => 'A', 'lesson_type_id' => LessonType::value('id'), 'customer_id' => $customer->id, 'date' => '2030-01-15',
            'start_time' => '16:00', 'length' => 60, 'customer_name' => 'Dara', 'contact' => '012345678']);
        $url = "/dashboard/customers/{$customer->id}/status";
        $coach = User::factory()->create(['role' => 'coach']);
        $this->actingAs($coach)->put($url, ['disabled' => true])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->put($url, ['disabled' => true])->assertSessionHasNoErrors();
        $this->get('/dashboard/customers?show=disabled')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('customers.data', 1)->where('customers.data.0.isDisabled', true)->where('customers.data.0.bookings', 1)
            ->where('counts.disabled', 1)->where('providers.0.isReady', true));

        // signed out at once, and signing in again is refused
        app('auth')->forgetGuards();
        $this->get('/account')->assertRedirect('/sign-in');
        app('auth')->shouldUse('web');
        $this->postJson('/enquiries', [])->assertUnauthorized();
        $this->signInWith('google', ['name' => 'New name'])->assertRedirect('/sign-in')->assertSessionHasErrors('sign_in');
        $this->assertGuest('customer');
        $this->assertSame([$customer->id, 'Dara'], [$booking->refresh()->customer_id, $customer->refresh()->name]);

        app('auth')->shouldUse('web');
        $this->actingAs(User::where('role', 'admin')->sole())->put($url, ['disabled' => false])->assertSessionHasNoErrors();
        app('auth')->forgetGuards();
        $this->signInWith('google')->assertRedirect('/account');
        $this->assertAuthenticated('customer');
    }

    /** @param  array<string, mixed>  $attributes */
    private function lessonWithoutAccount(string $ref, string $name, string $contact, array $attributes = []): Booking
    {
        return Booking::create(['ref' => $ref, 'lesson_type_id' => LessonType::value('id'), 'date' => '2030-01-15', 'start_time' => '15:00', 'length' => 30,
            'customer_name' => $name, 'contact' => $contact, 'status' => 'confirmed', ...$attributes]);
    }

    public function test_lessons_with_the_parents_phone_number_show_on_their_page_with_details(): void
    {
        $parent = Customer::factory()->create(['name' => 'Sok Dara', 'phone' => '012345678']);
        $swimmer = $parent->swimmers()->create(['name' => 'Sok Dara', 'is_owner' => true]);
        $this->lessonWithoutAccount('A', 'Dara Sok', '+855 12 345 678', ['notes' => 'First lesson']); // the same name, the other way round
        $this->lessonWithoutAccount('B', 'Lina', '012 345 678');
        $this->lessonWithoutAccount('C', 'Sok Dara', '012 999 999');
        $this->lessonWithoutAccount('D', 'Sok Dara', '@dara');

        $parent->connectBookings();
        $this->assertSame([$swimmer->id, null], [Booking::firstWhere('ref', 'A')->swimmer_id, Booking::firstWhere('ref', 'B')->swimmer_id]);
        $this->assertSame(['Lina', 'Sok Dara'], [Booking::firstWhere('ref', 'B')->swimmerName(), Booking::firstWhere('ref', 'B')->bookedBy()]);
        $this->assertSame(2, Booking::whereNull('customer_id')->count());

        $this->actingAs($parent, 'customer')->get('/account')->assertInertia(fn (AssertableInertia $page) => $page->has('bookings', 2)
            ->where('bookings', fn ($bookings) => $bookings->firstWhere('ref', 'A')['status'] === 'confirmed' && $bookings->firstWhere('ref', 'A')['isMe']
                && $bookings->firstWhere('ref', 'A')['notes'] === 'First lesson')
            ->missing('bookings.0.handledBy')->missing('bookings.0.cancelReason'));
    }

    public function test_a_lesson_staff_add_with_the_parents_number_is_theirs_too(): void
    {
        $parent = Customer::factory()->create(['phone' => '012345678']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $lesson = ['name' => 'Lina', 'lesson_type' => 'private', 'length' => 30, 'date' => now()->addWeek()->format('Y-m-d'), 'start' => '10:00', 'coach' => 'puch', 'status' => 'confirmed'];

        $this->post('/dashboard/bookings', [...$lesson, 'contact' => '+855 12 345 678'])->assertSessionHasNoErrors();
        $this->post('/dashboard/bookings', [...$lesson, 'contact' => '@lina', 'start' => '14:00'])->assertSessionHasNoErrors();
        $this->assertSame([$parent->id, null], Booking::orderBy('id')->pluck('customer_id')->all());
    }

    public function test_signing_up_connects_lessons_but_changing_the_number_does_not(): void
    {
        $this->lessonWithoutAccount('A', 'Lina', '012 345 678');
        $this->lessonWithoutAccount('B', 'Vanna', '012 999 999');
        $parent = Customer::factory()->notSetUp()->create();

        $this->actingAs($parent, 'customer')->post('/account/setup', ['phone' => '012345678', 'password' => 'swim-fast-1', 'password_confirmation' => 'swim-fast-1'])->assertRedirect('/account');
        $this->assertSame(['A'], $parent->bookings()->pluck('ref')->all());

        // trying other numbers later must not show other people's lessons
        $this->put('/account/phone', ['phone' => '012999999', 'current_password' => 'swim-fast-1'])->assertSessionHasNoErrors();
        $this->assertSame(['A'], $parent->bookings()->pluck('ref')->all());
    }
}
