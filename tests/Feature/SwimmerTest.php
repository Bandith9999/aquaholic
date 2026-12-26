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
        $this->get('/dashboard/customers')->assertInertia(fn (AssertableInertia $page) => $page->where('customers.data.0.swimmers.0.name', 'Nita Sok')
            ->where('customers.data.0.swimmers.0.age', 9)->where('customers.data.0.swimmers.0.current_level', Swimmer::LEVELS[1]));
        $this->delete("/dashboard/swimmers/{$swimmer->id}");
        $this->assertModelMissing($swimmer);
    }

    public function test_coach_manages_only_swimmers_of_users_they_teach(): void
    {
        $stranger = Swimmer::factory()->create();
        $this->actingAs($this->coachWithLessonFor($this->customer));

        $this->post('/dashboard/swimmers', ['is_owner' => false, 'customer' => $this->customer->id, 'name' => 'Nita'])->assertSessionHasNoErrors();
        $this->get('/dashboard/swimmers')->assertRedirect('/dashboard/customers');
        $this->get('/dashboard/customers')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('customers.data', 1)->where('customers.data.0.id', $this->customer->id)->where('customers.data.0.swimmers.0.name', 'Nita')
            ->missing('customers.data.0.email')->has('providers', 0));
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
