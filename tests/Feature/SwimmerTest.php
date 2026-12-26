<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\Customer;
use App\Models\LessonType;
use App\Models\Swimmer;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SwimmerTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        $this->travelTo('2030-01-10');
        $this->customer = Customer::factory()->create();
    }

    private function coachWithLessonFor(?Customer $customer): User
    {
        $coachId = Coach::where('slug', 'puch')->value('id');
        if ($customer) {
            Booking::create(['ref' => 'A', 'lesson_type_id' => LessonType::value('id'), 'coach_id' => $coachId, 'customer_id' => $customer->id,
                'date' => '2030-01-15', 'start_time' => '16:00', 'length' => 60, 'customer_name' => 'Parent', 'contact' => '012345678']);
        }

        return User::factory()->create(['role' => 'coach', 'coach_id' => $coachId]);
    }

    public function test_a_user_sees_their_swimmers_and_progress_but_not_the_staff_notes(): void
    {
        Swimmer::factory()->create(['name' => 'Someone else']);
        Swimmer::factory()->for($this->customer)->create(['name' => 'Nita', 'age' => 8, 'current_level' => Swimmer::LEVELS[2], 'notes' => 'Afraid of deep water']);
        $this->get('/account/swimmers')->assertRedirect('/sign-in');

        $this->actingAs($this->customer, 'customer')->get('/account/swimmers')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('account-swimmers')->has('swimmers', 1)->where('swimmers.0.name', 'Nita')->where('swimmers.0.age', 8)
            ->where('swimmers.0.start_level', Swimmer::LEVELS[0])->where('swimmers.0.current_level', Swimmer::LEVELS[2])
            ->missing('swimmers.0.notes'));
    }

    public function test_the_owner_and_their_children_can_swim_but_there_is_one_owner(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/dashboard/swimmers', ['customer' => $this->customer->id, 'is_owner' => true, 'name' => 'Dara'])->assertSessionHasNoErrors();
        $this->post('/dashboard/swimmers', ['customer' => $this->customer->id, 'is_owner' => false, 'name' => 'Nita'])->assertSessionHasNoErrors();
        [$owner, $child] = $this->customer->swimmers()->orderByDesc('is_owner')->get();

        $this->post('/dashboard/swimmers', ['customer' => $this->customer->id, 'is_owner' => true, 'name' => 'Dara again'])->assertSessionHasErrors('is_owner');
        $this->put("/dashboard/swimmers/{$child->id}", ['is_owner' => true, 'name' => 'Nita'])->assertSessionHasErrors('is_owner');
        $this->put("/dashboard/swimmers/{$owner->id}", ['is_owner' => true, 'name' => 'Dara Sok'])->assertSessionHasNoErrors();

        $booking = new Booking(['customer_name' => 'Dara', 'date' => '2030-01-15', 'start_time' => '16:00', 'length' => 60]);
        $this->assertNull($booking->setRelation('swimmer', $owner)->toDashboardArray(false)['bookedBy']);
        $this->assertSame('Dara', $booking->setRelation('swimmer', $child)->toDashboardArray(false)['bookedBy']);
    }

    public function test_users_cannot_add_change_or_remove_swimmers(): void
    {
        $swimmer = Swimmer::factory()->for($this->customer)->create(['name' => 'Nita']);
        $this->actingAs($this->customer, 'customer');
        $data = ['is_owner' => false, 'customer' => $this->customer->id, 'name' => 'X'];

        $this->post('/account/swimmers', $data)->assertMethodNotAllowed();
        $this->put("/account/swimmers/{$swimmer->id}", $data)->assertNotFound();
        $this->delete("/account/swimmers/{$swimmer->id}")->assertNotFound();
        $this->post('/dashboard/swimmers', $data)->assertRedirect('/login');
        $this->put("/dashboard/swimmers/{$swimmer->id}", $data)->assertRedirect('/login');
        $this->delete("/dashboard/swimmers/{$swimmer->id}")->assertRedirect('/login');
        $this->assertSame(['Nita'], Swimmer::pluck('name')->all());
    }

    public function test_admin_adds_edits_and_deletes_swimmers_for_a_user(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->post('/dashboard/swimmers', ['is_owner' => false, 'name' => 'Nita'])->assertSessionHasErrors('customer');
        $this->post('/dashboard/swimmers', ['is_owner' => false, 'customer' => $this->customer->id, 'name' => 'Nita'])->assertSessionHasNoErrors();
        $swimmer = $this->customer->swimmers()->sole();
        $this->put("/dashboard/swimmers/{$swimmer->id}", ['is_owner' => false, 'name' => 'Nita Sok', 'age' => 9, 'start_level' => Swimmer::LEVELS[0], 'current_level' => Swimmer::LEVELS[1]])->assertSessionHasNoErrors();
        $this->put("/dashboard/swimmers/{$swimmer->id}", ['is_owner' => false, 'name' => '', 'age' => 200, 'start_level' => 'Expert', 'current_level' => 'Expert'])
            ->assertSessionHasErrors(['name', 'age', 'start_level', 'current_level']);
        $this->get("/dashboard/customers/{$this->customer->id}")->assertInertia(fn (AssertableInertia $page) => $page->component('dashboard/customer')
            ->where('customer.swimmers.0.name', 'Nita Sok')->where('customer.swimmers.0.age', 9)->where('customer.swimmers.0.current_level', Swimmer::LEVELS[1]));
        $this->delete("/dashboard/swimmers/{$swimmer->id}");
        $this->assertModelMissing($swimmer);
    }

    public function test_an_account_shows_the_coachs_note_after_each_session(): void
    {
        $swimmer = Swimmer::factory()->for($this->customer)->create();
        $puch = $this->coachWithLessonFor($this->customer);
        $imra = Coach::where('slug', 'imra')->value('id');
        $lesson = fn (string $ref, array $more) => Booking::create(['ref' => $ref, 'lesson_type_id' => LessonType::value('id'), 'coach_id' => $puch->coach_id,
            'customer_id' => $this->customer->id, 'swimmer_id' => $swimmer->id, 'date' => '2030-01-05', 'start_time' => '16:00', 'length' => 60,
            'customer_name' => 'Parent', 'contact' => '012345678', 'status' => 'done', ...$more]);
        $lesson('B', ['report_note' => 'Floats alone.', 'report_photos' => ['a.jpg']]);
        $lesson('C', ['date' => '2030-01-04', 'coach_id' => $imra, 'report_note' => 'Kicks well.', 'report_photos' => ['b.jpg']]);
        $lesson('D', ['date' => '2030-01-20', 'coach_id' => $imra, 'status' => 'confirmed']);
        $lesson('E', ['date' => '2030-01-03', 'status' => 'cancelled']);
        $url = "/dashboard/customers/{$this->customer->id}";

        // their own lessons in full; of another coach's only finished ones, without contact and photos
        $this->actingAs($puch)->get($url)->assertInertia(fn (AssertableInertia $page) => $page->has('sessions', 3)
            ->where('sessions.1.reportNote', 'Floats alone.')->where('sessions.1.canReport', true)->has('sessions.1.reportPhotos', 1)
            ->where('sessions.2.reportNote', 'Kicks well.')->where('sessions.2.canReport', false)->has('sessions.2.reportPhotos', 0)->missing('sessions.2.contact'));
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url)->assertInertia(fn (AssertableInertia $page) => $page
            ->has('sessions', 4)->where('sessions.0.status', 'confirmed')->where('sessions.0.swimmer', $swimmer->id));
    }

    public function test_a_coach_moves_the_step_after_finishing_the_latest_session(): void
    {
        $swimmer = Swimmer::factory()->for($this->customer)->create(['start_level' => Swimmer::LEVELS[0], 'current_level' => Swimmer::LEVELS[0]]);
        $puch = $this->coachWithLessonFor($this->customer);
        $lesson = Booking::sole();
        $lesson->update(['swimmer_id' => $swimmer->id, 'status' => 'confirmed']);
        $url = "/dashboard/swimmers/{$swimmer->id}/step";
        $level = fn () => $swimmer->refresh()->current_level;

        $this->actingAs($puch)->put($url, ['level' => Swimmer::LEVELS[1]])->assertSessionHasErrors('level');
        $this->travelTo('2030-01-16');
        $this->put($url, ['level' => Swimmer::LEVELS[1]])->assertSessionHasErrors('level');
        $this->assertSame(Swimmer::LEVELS[0], $level());

        // while marking it as done or in the report afterwards, one step at a time
        $this->post("/dashboard/bookings/{$lesson->id}/report", ['move_to' => Swimmer::LEVELS[1]])->assertSessionHasNoErrors();
        $this->assertSame(Swimmer::LEVELS[1], $level());
        $this->post("/dashboard/bookings/{$lesson->id}/report", ['move_to' => Swimmer::LEVELS[3]]);
        $this->assertSame(Swimmer::LEVELS[1], $level());
        $this->post("/dashboard/bookings/{$lesson->id}/report", ['move_to' => Swimmer::LEVELS[0]]);
        $this->assertSame(Swimmer::LEVELS[0], $level());
        $this->post("/dashboard/bookings/{$lesson->id}/report", ['move_to' => Swimmer::LEVELS[1]]);
        $this->assertSame(Swimmer::LEVELS[1], $level());

        // or on the account page, one step at a time, both ways
        $this->put($url, ['level' => Swimmer::LEVELS[3]])->assertSessionHasErrors('level');
        $this->put($url, ['level' => Swimmer::LEVELS[2]])->assertSessionHasNoErrors();
        $this->assertSame(Swimmer::LEVELS[2], $level());
        $this->put($url, ['level' => Swimmer::LEVELS[1]])->assertSessionHasNoErrors();
        $this->assertSame([Swimmer::LEVELS[1], Swimmer::LEVELS[0]], [$level(), $swimmer->start_level]);

        $other = User::factory()->create(['role' => 'coach', 'coach_id' => Coach::where('slug', 'imra')->value('id')]);
        $this->actingAs($other)->put($url, ['level' => Swimmer::LEVELS[2]])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->put($url, ['level' => Swimmer::LEVELS[2]])->assertSessionHasNoErrors();
        $this->assertSame(Swimmer::LEVELS[2], $level());
    }

    public function test_the_report_can_say_who_swam_when_nobody_was_chosen(): void
    {
        $swimmer = Swimmer::factory()->for($this->customer)->create(['start_level' => null, 'current_level' => null]);
        $stranger = Swimmer::factory()->create();
        $this->actingAs($this->coachWithLessonFor($this->customer));
        $lesson = Booking::sole();
        $lesson->update(['status' => 'confirmed']);
        $this->travelTo('2030-01-16');
        $url = "/dashboard/bookings/{$lesson->id}/report";

        $this->post($url, ['swimmer' => $stranger->id])->assertSessionHasErrors('swimmer');
        $this->get("/dashboard/customers/{$this->customer->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('sessions.0.swimmers', 1)->where('sessions.0.swimmers.0.id', $swimmer->id)->has('swimLevels', 4));
        $this->post($url, ['swimmer' => $swimmer->id, 'move_to' => Swimmer::LEVELS[0]])->assertSessionHasNoErrors();

        $this->assertSame($swimmer->id, $lesson->refresh()->swimmer_id);
        $this->assertSame([Swimmer::LEVELS[0], Swimmer::LEVELS[0]], [$swimmer->refresh()->start_level, $swimmer->current_level]);
    }

    public function test_staff_link_a_lesson_to_one_of_the_users_swimmers(): void
    {
        $swimmer = Swimmer::factory()->for($this->customer)->create();
        $stranger = Swimmer::factory()->create();
        $puch = $this->coachWithLessonFor($this->customer);
        $lesson = Booking::sole();

        $this->actingAs($puch)->put("/dashboard/bookings/{$lesson->id}/swimmer", ['swimmer' => $stranger->id])->assertSessionHasErrors('swimmer');
        $this->put("/dashboard/bookings/{$lesson->id}/swimmer", ['swimmer' => $swimmer->id])->assertSessionHasNoErrors();
        $this->assertSame($swimmer->id, $lesson->refresh()->swimmer_id);

        $other = User::factory()->create(['role' => 'coach', 'coach_id' => Coach::where('slug', 'imra')->value('id')]);
        $this->actingAs($other)->put("/dashboard/bookings/{$lesson->id}/swimmer", ['swimmer' => $swimmer->id])->assertForbidden();
    }

    public function test_a_lesson_staff_book_for_a_swimmer_goes_on_their_record(): void
    {
        $swimmer = Swimmer::factory()->for($this->customer)->create(['name' => 'Nita']);
        $stranger = Swimmer::factory()->create();
        $data = ['name' => 'Nita', 'contact' => '012 999 888', 'lesson_type' => 'private', 'length' => 60, 'date' => '2030-01-16', 'start' => '16:00', 'status' => 'confirmed'];
        $this->actingAs($this->coachWithLessonFor($this->customer));

        $this->post('/dashboard/bookings', [...$data, 'swimmer' => $stranger->id])->assertForbidden();
        $this->post('/dashboard/bookings', [...$data, 'swimmer' => $swimmer->id])->assertSessionHasNoErrors();

        $lesson = $swimmer->customer->bookings()->where('swimmer_id', $swimmer->id)->sole();
        $this->assertSame(['Nita', $this->customer->name], [$lesson->swimmerName(), $lesson->customer_name]);
        $this->assertSame('012 999 888', $this->customer->refresh()->contact);
    }

    /** @param  list<string>  $found */
    #[DataProvider('searches')]
    public function test_admin_searches_and_filters_user_accounts(string $query, array $found): void
    {
        $this->customer->update(['name' => 'Dara Sok', 'email' => 'dara@example.com', 'contact' => '012 345-678']);
        Swimmer::factory()->for($this->customer)->create(['name' => 'Nita', 'current_level' => Swimmer::LEVELS[2]]);
        $vanna = Customer::factory()->create(['name' => 'Vanna', 'email' => 'v@example.com', 'contact' => '+855 99 111 222']);
        Swimmer::factory()->for($vanna)->create(['name' => 'Bopha']);
        Customer::factory()->create(['name' => 'Lina', 'email' => 'lina@example.com', 'contact' => '@lina_swims']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/dashboard/customers?'.$query)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('customers.data', fn ($rows) => collect($rows)->pluck('name')->sort()->values()->all() === $found));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function searches(): array
    {
        return [
            'everyone' => ['', ['Dara Sok', 'Lina', 'Vanna']],
            'account name' => ['search=dara', ['Dara Sok']],
            'swimmer name' => ['search=boph', ['Vanna']],
            'email' => ['search=lina%40example', ['Lina']],
            'telegram' => ['search=%40lina_', ['Lina']],
            'phone without spaces' => ['search=012345678', ['Dara Sok']],
            'phone with country code' => ['search=%2B85512345678', ['Dara Sok']],
            'local phone saved with country code' => ['search=099+111+222', ['Vanna']],
            'with swimmers' => ['show=with', ['Dara Sok', 'Vanna']],
            'without swimmers' => ['show=without', ['Lina']],
            'progress' => ['level='.urlencode(Swimmer::LEVELS[2]), ['Dara Sok']],
            'search and filter together' => ['search=example&show=with', ['Dara Sok', 'Vanna']],
            'nothing' => ['search=nobody', []],
        ];
    }

    public function test_coach_manages_only_swimmers_of_users_they_teach(): void
    {
        $stranger = Swimmer::factory()->create();
        $this->actingAs($this->coachWithLessonFor($this->customer));

        $this->post('/dashboard/swimmers', ['is_owner' => false, 'customer' => $this->customer->id, 'name' => 'Nita'])->assertSessionHasNoErrors();
        $this->get('/dashboard/swimmers')->assertRedirect('/dashboard/customers');
        $this->get('/dashboard/customers')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('customers.data', 1)->where('customers.data.0.id', $this->customer->id)->where('customers.data.0.swimmers', ['Nita'])
            ->missing('customers.data.0.email')->has('providers', 0));
        $this->get("/dashboard/customers/{$this->customer->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('customer.swimmers.0.name', 'Nita')->missing('customer.email'));
        $this->get("/dashboard/customers/{$stranger->customer_id}")->assertForbidden();
        // an email they cannot see cannot be found by searching either
        $this->get('/dashboard/customers?search='.urlencode($this->customer->email))->assertInertia(fn (AssertableInertia $page) => $page->has('customers.data', 0));
        $this->post('/dashboard/swimmers', ['is_owner' => false, 'customer' => $stranger->customer_id, 'name' => 'X'])->assertForbidden();
        $this->put("/dashboard/swimmers/{$stranger->id}", ['is_owner' => false, 'name' => 'X'])->assertForbidden();
        $this->delete('/dashboard/swimmers/'.$this->customer->swimmers()->value('id'))->assertForbidden();
    }

    public function test_booking_for_a_swimmer_shows_their_name_to_staff(): void
    {
        $swimmer = Swimmer::factory()->for($this->customer)->create(['name' => 'Nita', 'age' => 8]);
        $stranger = Swimmer::factory()->create();
        $request = fn (string $ref, int $id) => ['ref' => $ref, 'lesson_type' => 'private', 'length' => 60, 'date' => '2030-01-15', 'start' => '16:00',
            'coach' => null, 'name' => 'Dara', 'contact' => '012345678', 'swimmer' => $id];

        $this->actingAs($this->customer, 'customer')->postJson('/bookings', $request('AQ-300115-ABC', $swimmer->id))->assertCreated();
        $this->postJson('/bookings', $request('AQ-300115-DEF', $stranger->id))->assertCreated();

        $booking = Booking::where('ref', 'AQ-300115-ABC')->sole()->toDashboardArray(forAdmin: true);
        $this->assertSame(['Nita', 'Dara', '8'], [$booking['customer'], $booking['bookedBy'], $booking['age']]);
        $this->assertNull(Booking::where('ref', 'AQ-300115-DEF')->value('swimmer_id'));
    }
}
