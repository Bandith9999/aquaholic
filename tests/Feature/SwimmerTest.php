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
use Illuminate\Testing\TestResponse;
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

    public function test_the_menu_says_parent_or_swimmer(): void
    {
        $customer = Customer::factory()->create();
        $assertRole = fn (string $role) => $this->actingAs($customer, 'customer')->get('/')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('account.customer.role', $role));

        $assertRole('Parent or swimmer'); // nobody added yet
        $owner = Swimmer::factory()->for($customer)->create();
        $owner->update(['is_owner' => true]);
        $assertRole('Swimmer');
        Swimmer::factory()->for($customer)->create();
        $assertRole('Parent and swimmer');
        $owner->delete();
        $assertRole('Parent');
    }

    public function test_a_user_sees_their_swimmers_and_progress_but_not_the_staff_notes(): void
    {
        Swimmer::factory()->create(['name' => 'Someone else']);
        Swimmer::factory()->for($this->customer)->create(['name' => 'Nita', 'age' => 8, 'current_level' => Swimmer::LEVELS[2], 'notes' => 'Afraid of deep water']);
        $this->get('/account/swimmers')->assertRedirect('/sign-in');

        $this->actingAs($this->customer, 'customer')->get('/account/swimmers')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('account-swimmers')->has('swimmers', 1)->where('swimmers.0.name', 'Nita')->where('swimmers.0.level', Swimmer::LEVELS[2])
            ->where('swimmers.0.next', null)->has('swimmers.0.lessons', 0)->missing('swimmers.0.notes'));
    }

    public function test_a_parent_sees_each_swimmers_next_lesson_and_history_with_approved_notes_only(): void
    {
        $this->travelTo('2030-01-16');
        [$nita, $sok] = [Swimmer::factory()->for($this->customer)->create(['name' => 'Nita']), Swimmer::factory()->for($this->customer)->create(['name' => 'Sok'])];
        $lesson = fn (string $ref, array $more) => Booking::create(['ref' => $ref, 'lesson_type_id' => LessonType::value('id'), 'coach_id' => Coach::where('slug', 'puch')->value('id'),
            'customer_id' => $this->customer->id, 'swimmer_id' => $nita->id, 'date' => '2030-01-05', 'start_time' => '16:00', 'length' => 60,
            'customer_name' => 'Parent', 'contact' => '012345678', 'status' => 'done', ...$more]);
        $lesson('A', ['date' => '2030-01-04', 'report_note' => 'Floats alone.', 'report_approved_at' => now()]);
        $lesson('B', ['report_note' => 'Not checked yet.', 'report_photos' => ['a.jpg']]);
        $lesson('C', ['date' => '2030-01-25', 'status' => 'confirmed']);
        $lesson('D', ['date' => '2030-01-20', 'status' => 'confirmed']);
        $lesson('E', ['date' => '2030-01-18', 'status' => 'pending']);
        $lesson('F', ['date' => '2030-01-03', 'status' => 'cancelled']);
        $lesson('G', ['swimmer_id' => $sok->id, 'date' => '2030-01-02']);

        $this->actingAs($this->customer, 'customer')->get('/account/swimmers')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('swimmers.0.lessons', 2)->where('swimmers.0.next.ref', 'D')
            ->where('swimmers.0.lessons.0.ref', 'B')->where('swimmers.0.lessons.0.note', null)->missing('swimmers.0.lessons.0.photos')->missing('swimmers.0.lessons.0.price')
            ->where('swimmers.0.lessons.1.note', 'Floats alone.')->where('swimmers.0.lessons.1.coach', 'Puch')
            ->has('swimmers.1.lessons', 1)->where('swimmers.1.lessons.0.ref', 'G')->where('swimmers.1.next', null));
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

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url)->assertInertia(fn (AssertableInertia $page) => $page
            ->has('sessions', 4)->where('sessions.0.status', 'confirmed')->where('sessions.0.swimmerId', $swimmer->id)
            ->where('sessions.2.reportNote', 'Floats alone.')->has('sessions.2.reportPhotos', 1)->where('sessions.3.reportNote', 'Kicks well.'));
    }

    public function test_a_coach_moves_the_step_in_the_report_and_an_admin_on_the_account_page(): void
    {
        $swimmer = Swimmer::factory()->for($this->customer)->create(['start_level' => Swimmer::LEVELS[0], 'current_level' => Swimmer::LEVELS[0]]);
        $puch = $this->coachWithLessonFor($this->customer);
        $lesson = Booking::sole();
        $lesson->update(['swimmer_id' => $swimmer->id, 'status' => 'confirmed']);
        $url = "/dashboard/swimmers/{$swimmer->id}/step";
        $level = fn () => $swimmer->refresh()->current_level;

        $this->travelTo('2030-01-16');
        $this->actingAs($puch)->put($url, ['level' => Swimmer::LEVELS[1]])->assertForbidden();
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

        // on the account page, one step at a time, both ways
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->put($url, ['level' => Swimmer::LEVELS[3]])->assertSessionHasErrors('level');
        $this->put($url, ['level' => Swimmer::LEVELS[2]])->assertSessionHasNoErrors();
        $this->assertSame(Swimmer::LEVELS[2], $level());
        $this->put($url, ['level' => Swimmer::LEVELS[1]])->assertSessionHasNoErrors();
        $this->assertSame([Swimmer::LEVELS[1], Swimmer::LEVELS[0]], [$level(), $swimmer->start_level]);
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
        $this->get('/dashboard/coaches/puch/schedule?date=2030-01-15')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('calendar.bookings.0.swimmers', 1)->where('calendar.bookings.0.swimmers.0.id', $swimmer->id)->has('swimLevels', 4));
        $this->post($url, ['swimmer' => $swimmer->id, 'move_to' => Swimmer::LEVELS[0]])->assertSessionHasNoErrors();

        $this->assertSame($swimmer->id, $lesson->refresh()->swimmer_id);
        $this->assertSame([Swimmer::LEVELS[0], Swimmer::LEVELS[0]], [$swimmer->refresh()->start_level, $swimmer->current_level]);
    }

    public function test_admin_links_a_lesson_to_one_of_the_users_swimmers(): void
    {
        $swimmer = Swimmer::factory()->for($this->customer)->create();
        $stranger = Swimmer::factory()->create();
        $puch = $this->coachWithLessonFor($this->customer);
        $lesson = Booking::sole();

        $this->actingAs($puch)->put("/dashboard/bookings/{$lesson->id}/swimmer", ['swimmer' => $swimmer->id])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->put("/dashboard/bookings/{$lesson->id}/swimmer", ['swimmer' => $stranger->id])->assertSessionHasErrors('swimmer');
        $this->put("/dashboard/bookings/{$lesson->id}/swimmer", ['swimmer' => $swimmer->id])->assertSessionHasNoErrors();
        $this->assertSame($swimmer->id, $lesson->refresh()->swimmer_id);
    }

    public function test_a_lesson_an_admin_books_for_a_swimmer_goes_on_their_record(): void
    {
        $swimmer = Swimmer::factory()->for($this->customer)->create(['name' => 'Nita']);
        $data = ['name' => 'Nita', 'contact' => '012 999 888', 'lesson_type' => 'private', 'length' => 60, 'date' => '2030-01-16', 'start' => '16:00', 'status' => 'confirmed'];
        $this->actingAs($this->coachWithLessonFor($this->customer));

        $this->post('/dashboard/bookings', [...$data, 'swimmer' => $swimmer->id])->assertSessionHasErrors('swimmer');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/dashboard/bookings', [...$data, 'coach' => 'puch', 'swimmer' => $swimmer->id])->assertSessionHasNoErrors();

        $lesson = $swimmer->customer->bookings()->where('swimmer_id', $swimmer->id)->sole();
        $this->assertSame(['Nita', $this->customer->name], [$lesson->swimmerName(), $lesson->customer_name]);
        $this->assertSame('012 999 888', $this->customer->refresh()->contact);
    }

    /** @param  array<string, mixed>  $changes */
    private function byHand(array $changes = []): TestResponse
    {
        return $this->post('/dashboard/bookings', ['name' => 'Kinsley Sok', 'contact' => '012 999 888', 'swimmer_age' => '6', 'lesson_type' => 'private', 'length' => 45,
            'date' => '2030-01-16', 'start' => '10:00', 'coach' => 'puch', 'location' => 'J Tower', ...$changes]);
    }

    public function test_a_swimmer_booked_by_hand_is_kept_and_found_by_the_first_letters(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->byHand()->assertSessionHasNoErrors();
        $swimmer = Swimmer::sole();
        $this->assertSame([null, 'Kinsley Sok', '012 999 888', 6], [$swimmer->customer_id, $swimmer->name, $swimmer->contact, $swimmer->age]);
        $this->assertNull(Booking::sole()->bookedBy());

        foreach (['k', 'Ki', 'so'] as $letters) {
            $this->getJson('/dashboard/swimmers/find?name='.$letters)->assertExactJson([['id' => $swimmer->id, 'name' => 'Kinsley Sok', 'age' => 6, 'parent' => null,
                'contact' => '012 999 888', 'lesson' => 'private', 'length' => 45, 'location' => 'J Tower', 'coach' => 'puch']]);
        }
        foreach (['', 'insley', '%', '_'] as $letters) {
            $this->getJson('/dashboard/swimmers/find?name='.urlencode($letters))->assertExactJson([]);
        }

        // chosen from the list, or typed again: one swimmer
        $this->byHand(['swimmer' => $swimmer->id, 'start' => '12:00', 'contact' => '012 999 777'])->assertSessionHasNoErrors();
        $this->byHand(['name' => 'sok kinsley', 'start' => '14:00', 'contact' => '+855 12 999 777', 'more' => [['date' => '2030-01-17', 'start' => '14:00']]])->assertSessionHasNoErrors();
        $this->assertSame(4, $swimmer->bookings()->count());
        // the same name with another number is someone else
        $this->byHand(['start' => '16:00', 'contact' => '011 222 333'])->assertSessionHasNoErrors();
        $this->assertSame(2, Swimmer::count());
    }

    public function test_coaches_only_find_and_choose_swimmers_of_their_own_lessons(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->byHand();
        $swimmer = Swimmer::sole();
        $coach = fn (string $slug) => $this->actingAs(User::factory()->create(['role' => 'coach', 'coach_id' => Coach::firstWhere('slug', $slug)->id]));

        $coach('imra')->getJson('/dashboard/swimmers/find?name=k')->assertExactJson([]);
        $this->byHand(['swimmer' => $swimmer->id])->assertSessionHasErrors('swimmer');
        $coach('puch')->getJson('/dashboard/swimmers/find?name=k')->assertJsonCount(1);
        $this->byHand(['swimmer' => $swimmer->id, 'start' => '12:00', 'coach' => null])->assertSessionHasNoErrors();
        $this->assertSame(2, $swimmer->bookings()->count());
        $this->put("/dashboard/swimmers/{$swimmer->id}/account", ['customer' => $this->customer->id])->assertForbidden();
    }

    public function test_an_admin_adds_a_swimmer_booked_by_hand_to_a_parent_account(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->byHand();
        $swimmer = Swimmer::sole();
        $this->get('/dashboard/customers/'.$this->customer->id)->assertInertia(fn (AssertableInertia $page) => $page->where('hasFreeSwimmers', true));

        $this->put("/dashboard/swimmers/{$swimmer->id}/account", ['customer' => $this->customer->id])->assertSessionHasNoErrors();
        $this->assertSame($this->customer->id, $swimmer->refresh()->customer_id);
        $lesson = $this->customer->bookings()->sole();
        $this->assertSame([$swimmer->id, 'Kinsley Sok', $this->customer->name], [$lesson->swimmer_id, $lesson->swimmerName(), $lesson->bookedBy()]);
        $this->getJson('/dashboard/swimmers/find?free=1&name=k')->assertExactJson([]);
        $this->getJson('/dashboard/swimmers/find?name=k')->assertJsonPath('0.parent', $this->customer->name);
        $this->put("/dashboard/swimmers/{$swimmer->id}/account", ['customer' => Customer::factory()->create()->id])->assertSessionHasErrors('swimmer');
    }

    public function test_a_parent_who_signs_up_with_the_number_gets_the_swimmer_and_no_double(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->byHand();
        $this->byHand(['name' => 'Nita', 'start' => '12:00']);
        $this->customer->update(['phone' => '012999888']);
        $known = $this->customer->swimmers()->create(['name' => 'Nita', 'notes' => 'Shy']);
        $this->customer->connectBookings();

        $this->assertSame(['Kinsley Sok', 'Nita'], $this->customer->swimmers()->orderBy('name')->pluck('name')->all());
        $this->assertSame(6, $known->refresh()->age);
        $this->assertSame(1, $known->bookings()->count());
        // from now on a new name with this number is a new child of the account
        $this->byHand(['name' => 'Lina', 'start' => '15:00'])->assertSessionHasNoErrors();
        $this->assertSame($this->customer->id, Swimmer::firstWhere('name', 'Lina')->customer_id);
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

    public function test_coaches_cannot_open_user_accounts_or_change_swimmers(): void
    {
        $swimmer = Swimmer::factory()->for($this->customer)->create();
        $this->actingAs($this->coachWithLessonFor($this->customer)); // not even of a user they teach

        $this->get('/dashboard/customers')->assertForbidden();
        $this->get("/dashboard/customers/{$this->customer->id}")->assertForbidden();
        $this->post('/dashboard/swimmers', ['is_owner' => false, 'customer' => $this->customer->id, 'name' => 'Nita'])->assertForbidden();
        $this->put("/dashboard/swimmers/{$swimmer->id}", ['is_owner' => false, 'name' => 'X'])->assertForbidden();
        $this->delete("/dashboard/swimmers/{$swimmer->id}")->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/dashboard/swimmers')->assertRedirect('/dashboard/customers');
    }

    public function test_booking_for_a_swimmer_shows_their_name_to_staff(): void
    {
        $swimmer = Swimmer::factory()->for($this->customer)->create(['name' => 'Nita', 'age' => 8]);
        $stranger = Swimmer::factory()->create();
        $request = fn (string $ref, int $id) => ['ref' => $ref, 'lesson_type' => 'private', 'length' => 60, 'date' => '2030-01-15', 'start' => '16:00',
            'coach' => 'puch', 'name' => 'Dara', 'swimmer_name' => 'Dara', 'contact' => '012345678', 'swimmer' => $id];

        $this->actingAs($this->customer, 'customer')->postJson('/bookings', $request('AQ-300115-ABC', $swimmer->id))->assertCreated();
        $this->postJson('/bookings', [...$request('AQ-300115-DEF', $stranger->id), 'start' => '17:00'])->assertCreated();

        $booking = Booking::where('ref', 'AQ-300115-ABC')->sole()->toDashboardArray(forAdmin: true);
        $this->assertSame(['Nita', 'Dara', '8'], [$booking['customer'], $booking['bookedBy'], $booking['age']]);
        $this->assertNull(Booking::where('ref', 'AQ-300115-DEF')->value('swimmer_id'));
    }

    public function test_a_new_swimmer_is_booked_by_name_and_added_by_an_admin_for_next_time(): void
    {
        $this->travelTo('2030-01-10');
        $this->customer->update(['name' => 'Dara']);
        $book = fn (string $ref, array $swimmer) => $this->actingAs($this->customer, 'customer')->postJson('/bookings', ['ref' => $ref, 'lesson_type' => 'private',
            'length' => 60, 'date' => '2030-01-15', 'start' => '16:00', 'coach' => 'puch', 'name' => 'Dara', 'contact' => '012345678', ...$swimmer]);
        $book('AQ-300115-AAA', [])->assertJsonValidationErrors('swimmer_name');
        $book('AQ-300115-AAA', ['swimmer_name' => 'Nitta', 'swimmer_age' => '7 years old'])->assertCreated();
        $book('AQ-300115-BBB', ['swimmer_name' => 'Rith', 'coach' => 'somavattey'])->assertCreated();

        $booking = Booking::firstWhere('ref', 'AQ-300115-AAA');
        $shown = $booking->toDashboardArray(forAdmin: true);
        $this->assertSame(['Nitta', 'Dara', 'Nitta', null], [$shown['customer'], $shown['bookedBy'], $shown['newSwimmer'], $shown['swimmerId']]);

        // the admin corrects the name; the lesson still goes on that swimmer's record, the other one does not
        app('auth')->shouldUse('web');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/dashboard/swimmers', ['customer' => $this->customer->id, 'is_owner' => false,
            'name' => 'Nita', 'age' => 7, 'booked_as' => 'Nitta'])->assertSessionHasNoErrors();
        $nita = $this->customer->swimmers()->sole();
        $this->assertSame([$nita->id, null], [$booking->refresh()->swimmer_id, Booking::firstWhere('ref', 'AQ-300115-BBB')->swimmer_id]);
        $this->assertNull($booking->toDashboardArray(forAdmin: true)['newSwimmer']);

        // next time the parent picks the swimmer, without typing anything
        $this->actingAs($this->customer, 'customer')->get('/book')->assertInertia(fn (AssertableInertia $page) => $page->where('swimmers.0.name', 'Nita'));
        $book('AQ-300115-CCC', ['swimmer' => $nita->id, 'start' => '17:00'])->assertCreated();
        $book('AQ-300115-DDD', ['swimmer_name' => 'Nita', 'start' => '18:00'])->assertCreated(); // typed again: the same swimmer
        $this->assertSame([$nita->id, '7'], [Booking::firstWhere('ref', 'AQ-300115-CCC')->swimmer_id, Booking::firstWhere('ref', 'AQ-300115-CCC')->swimmer_age]);
        $this->assertSame($nita->id, Booking::firstWhere('ref', 'AQ-300115-DDD')->swimmer_id);
    }

    public function test_a_parent_who_books_for_themselves_is_added_as_a_swimmer_without_an_admin(): void
    {
        $this->travelTo('2030-01-10');
        Swimmer::factory()->for($this->customer)->create(['name' => 'Nita']);
        $book = fn (string $ref, array $more) => $this->actingAs($this->customer, 'customer')->postJson('/bookings', ['ref' => $ref, 'lesson_type' => 'private', 'length' => 60,
            'date' => '2030-01-15', 'start' => '16:00', 'coach' => 'puch', 'name' => 'Dara', 'contact' => '012345678', ...$more]);
        $book('AQ-300115-AAA', ['for_me' => true, 'swimmer_age' => '27 years old'])->assertCreated();

        $owner = $this->customer->swimmers()->where('is_owner', true)->sole();
        $this->assertSame(['Dara', 27], [$owner->name, $owner->age]);
        $shown = Booking::sole()->toDashboardArray(forAdmin: true);
        $this->assertSame([$owner->id, 'Dara', null, null], [$shown['swimmerId'], $shown['customer'], $shown['bookedBy'], $shown['newSwimmer']]);

        // the parent sees "Me" on their own pages
        $this->get('/account')->assertInertia(fn (AssertableInertia $page) => $page->where('bookings.0.isMe', true));
        $this->get('/account/swimmers')->assertInertia(fn (AssertableInertia $page) => $page->where('swimmers.0.isMe', true)->where('swimmers.1.isMe', false));

        // again, from the same open page or picked from their swimmers: still one owner
        $book('AQ-300115-BBB', ['for_me' => true, 'coach' => 'somavattey'])->assertCreated();
        $book('AQ-300115-CCC', ['swimmer' => $owner->id, 'start' => '17:00'])->assertCreated();
        $this->assertSame([2, 3], [$this->customer->swimmers()->count(), $owner->bookings()->count()]);
    }
}
