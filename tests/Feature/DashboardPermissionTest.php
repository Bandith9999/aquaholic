<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\CoachPayment;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\LessonType;
use App\Models\NewsPost;
use App\Models\Payment;
use App\Models\Swimmer;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Walks every dashboard address, so one that is added without a lock fails here. */
class DashboardPermissionTest extends TestCase
{
    use RefreshDatabase;

    /** What a coach may open; the controllers check that it is their own. Everything else is for admins. */
    private const array COACH_ROUTES = [
        'index', 'calendar', 'password', 'telegram', 'telegram.update', 'telegram.destroy', 'notifications.read', 'notifications.open', 'notifications.destroy',
        'coaches.profile', 'coaches.profile.update', 'coaches.schedule', 'coaches.schedule.update', 'coaches.time-off.store', 'coaches.time-off.destroy',
        'pay.show', 'pay.receipt', 'bookings.store', 'bookings.places', 'swimmers.find', 'bookings.update', 'bookings.reschedule', 'bookings.location', 'bookings.weekly.stop', 'bookings.history', 'bookings.report', 'bookings.report.photo',
    ];

    /** Records of coach Imra, for the addresses. @var array<string, string|int> */
    private array $parameters;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::for('site', fn () => Limit::none()); // these tests open every address at once
        $this->seed(SiteSeeder::class);
        $imra = Coach::firstWhere('slug', 'imra');
        $customer = Customer::factory()->create();
        $swimmer = Swimmer::forceCreate(['customer_id' => $customer->id, 'name' => 'Dara']);
        $booking = Booking::create(['ref' => 'AQ-300115-ABC', 'lesson_type_id' => LessonType::value('id'), 'coach_id' => $imra->id, 'customer_id' => $customer->id,
            'swimmer_id' => $swimmer->id, 'date' => '2030-01-15', 'start_time' => '16:00', 'length' => 60, 'customer_name' => 'Dara', 'contact' => '012345678', 'status' => 'confirmed']);
        $imraUser = User::factory()->create(['role' => 'coach', 'coach_id' => $imra->id]);
        $coachPayment = CoachPayment::factory()->for($imra)->create();
        Storage::fake('local')->put('payment-receipts/a.png', 'a');
        Payment::factory()->for($booking)->create(['id' => $coachPayment->id, 'receipt' => 'a.png']);
        $this->parameters = [
            'coach' => 'imra', 'booking' => $booking->getRouteKey(), 'customer' => $customer->id, 'swimmer' => $swimmer->id, 'user' => $imraUser->id,
            'timeOff' => $imra->timeOffs()->create(['date' => '2030-01-20'])->id,
            'payment' => $coachPayment->id,
            'enquiry' => Enquiry::forceCreate(['name' => 'Dara', 'contact' => '012345678', 'message' => 'Which day?'])->id,
            'newsPost' => NewsPost::firstOrFail()->getRouteKey(),
            'page' => 'home', 'name' => 'photo.jpg', 'notification' => '00000000-0000-0000-0000-000000000000',
        ];
    }

    /** @return Collection<int, array{method: string, url: string, name: ?string, isAdminOnly: bool}> */
    private function dashboardRoutes(): Collection
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RouteDefinition $route) => $route->uri() === 'dashboard' || str_starts_with($route->uri(), 'dashboard/'))
            ->flatMap(fn (RouteDefinition $route) => collect($route->methods())->diff(['HEAD', 'OPTIONS', 'QUERY'])->map(fn (string $method) => [
                'method' => $method,
                'url' => '/'.preg_replace_callback('/\{(\w+)\}/', fn (array $match) => $this->parameters[$match[1]], $route->uri()),
                'name' => $route->getName(),
                'isAdminOnly' => in_array('can:admin', $route->gatherMiddleware(), true),
            ]))->values();
    }

    private function assertEveryAddressIsClosed(): void
    {
        $routes = $this->dashboardRoutes();
        $this->assertGreaterThan(50, $routes->count());
        foreach ($routes as ['method' => $method, 'url' => $url]) {
            $page = $this->call($method, $url);
            $this->assertSame([302, url('/login')], [$page->status(), $page->headers->get('Location')], "$method $url");
            $this->assertSame(401, $this->json($method, $url)->status(), "$method $url as data");
        }
    }

    public function test_a_guest_cannot_open_or_change_anything_in_the_dashboard(): void
    {
        $this->assertEveryAddressIsClosed();
    }

    public function test_a_parent_cannot_open_or_change_anything_in_the_dashboard(): void
    {
        $parent = Customer::factory()->create(['phone' => '012777888', 'password' => 'swim-fast-1']);
        $this->post('/login', ['username' => '012777888', 'password' => 'swim-fast-1'])->assertRedirect('/account');
        $this->assertAuthenticatedAs($parent, 'customer');
        $this->assertGuest('web');

        $this->assertEveryAddressIsClosed();
        $this->get('/account')->assertOk()->assertInertia(fn ($page) => $page->where('auth.user', null)->where('notifications', null));
    }

    public function test_a_parent_with_the_same_id_as_an_admin_is_still_a_parent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $parent = Customer::factory()->create(['id' => $admin->id + 1000, 'phone' => '012777888', 'password' => 'swim-fast-1']);
        User::whereKey($admin->id)->update(['id' => $parent->id]);

        $this->post('/login', ['username' => '012777888', 'password' => 'swim-fast-1', 'role' => 'admin'])->assertRedirect('/account');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_a_coach_cannot_use_admin_pages_or_another_coachs(): void
    {
        $this->travelTo('2030-01-10');
        $this->assertSame([], $this->dashboardRoutes()->reject->isAdminOnly->pluck('name')
            ->diff(array_map(fn (string $name) => 'dashboard.'.$name, self::COACH_ROUTES))->values()->all(), 'New address that is not locked to admins');
        $this->actingAs(User::factory()->create(['role' => 'coach', 'coach_id' => Coach::where('slug', 'puch')->value('id')]));

        $open = ['dashboard.index', 'dashboard.calendar', 'dashboard.password', 'dashboard.telegram', 'dashboard.telegram.update', 'dashboard.telegram.destroy', 'dashboard.notifications.read', 'dashboard.notifications.open', 'dashboard.notifications.destroy', 'dashboard.bookings.store', 'dashboard.bookings.places', 'dashboard.swimmers.find'];
        foreach ($this->dashboardRoutes()->reject(fn (array $route) => in_array($route['name'], $open, true)) as ['method' => $method, 'url' => $url]) {
            $this->assertSame(403, $this->call($method, $url)->status(), "$method $url");
        }
        $this->post('/dashboard/notifications/'.$this->parameters['notification'])->assertNotFound();
        $this->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page->has('lessons', 0));
    }

    public function test_an_account_without_a_coach_profile_sees_no_ones_data(): void
    {
        $this->travelTo('2030-01-10');
        $this->actingAs(User::factory()->create(['role' => 'coach', 'coach_id' => null]));

        $this->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page->has('lessons', 0));
        $this->get('/dashboard/calendar?date=2030-01-15&coach=imra')->assertOk()->assertInertia(fn ($page) => $page->has('calendar.bookings', 0)->where('schedule', null));
        $this->post('/dashboard/bookings', [])->assertForbidden();
        $this->get('/dashboard/pay/imra')->assertForbidden();
    }
}
