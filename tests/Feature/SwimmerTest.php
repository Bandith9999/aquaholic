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

    public function test_a_user_adds_edits_and_removes_their_swimmers(): void
    {
        $this->actingAs($this->customer, 'customer');

        $this->post('/account/swimmers', ['is_owner' => false, 'name' => 'Nita', 'birth_year' => 2022, 'level' => Swimmer::LEVELS[0]])->assertSessionHasNoErrors();
        $swimmer = $this->customer->swimmers()->sole();
        $this->get('/account/swimmers')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('account-swimmers')->where('swimmers.0.name', 'Nita')->where('swimmers.0.age', '8'));
        $this->put("/account/swimmers/{$swimmer->id}", ['is_owner' => false, 'name' => 'Nita Sok'])->assertSessionHasNoErrors();
        $this->assertSame('Nita Sok', $swimmer->refresh()->name);
        $this->post('/account/swimmers', ['is_owner' => false, 'name' => '', 'birth_year' => 2031, 'level' => 'Expert'])->assertSessionHasErrors(['name', 'birth_year', 'level']);
        $this->delete("/account/swimmers/{$swimmer->id}");
        $this->assertModelMissing($swimmer);
    }

    public function test_the_owner_and_their_children_can_swim_but_there_is_one_owner(): void
    {
        $this->actingAs($this->customer, 'customer');
        $this->post('/account/swimmers', ['is_owner' => true, 'name' => 'Dara'])->assertSessionHasNoErrors();
        $this->post('/account/swimmers', ['is_owner' => false, 'name' => 'Nita'])->assertSessionHasNoErrors();
        [$owner, $child] = $this->customer->swimmers()->orderByDesc('is_owner')->get();

        $this->post('/account/swimmers', ['is_owner' => true, 'name' => 'Dara again'])->assertSessionHasErrors('is_owner');
        $this->put("/account/swimmers/{$child->id}", ['is_owner' => true, 'name' => 'Nita'])->assertSessionHasErrors('is_owner');
        $this->put("/account/swimmers/{$owner->id}", ['is_owner' => true, 'name' => 'Dara Sok'])->assertSessionHasNoErrors();

        $booking = new Booking(['customer_name' => 'Dara', 'date' => '2030-01-15', 'start_time' => '16:00', 'length' => 60]);
        $this->assertNull($booking->setRelation('swimmer', $owner)->toDashboardArray(false)['bookedBy']);
        $this->assertSame('Dara', $booking->setRelation('swimmer', $child)->toDashboardArray(false)['bookedBy']);
    }

    public function test_users_cannot_touch_someone_elses_swimmers(): void
    {
        $other = Swimmer::factory()->create();
        $this->post('/account/swimmers', ['is_owner' => false, 'name' => 'X'])->assertForbidden();
        $this->get('/account/swimmers')->assertRedirect('/sign-in');

        $this->actingAs($this->customer, 'customer');
        $this->put("/account/swimmers/{$other->id}", ['is_owner' => false, 'name' => 'X'])->assertNotFound();
        $this->delete("/account/swimmers/{$other->id}")->assertNotFound();
        $this->assertModelExists($other);
    }

    public function test_admin_adds_edits_and_deletes_swimmers_for_a_user(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->post('/dashboard/swimmers', ['is_owner' => false, 'name' => 'Nita'])->assertSessionHasErrors('customer');
        $this->post('/dashboard/swimmers', ['is_owner' => false, 'customer' => $this->customer->id, 'name' => 'Nita'])->assertSessionHasNoErrors();
        $swimmer = $this->customer->swimmers()->sole();
        $this->put("/dashboard/swimmers/{$swimmer->id}", ['is_owner' => false, 'name' => 'Nita Sok'])->assertSessionHasNoErrors();
        $this->get('/dashboard/swimmers')->assertInertia(fn (AssertableInertia $page) => $page->where('customers.data.0.swimmers.0.name', 'Nita Sok'));
        $this->delete("/dashboard/swimmers/{$swimmer->id}");
        $this->assertModelMissing($swimmer);
    }

    public function test_coach_manages_only_swimmers_of_users_they_teach(): void
    {
        $stranger = Swimmer::factory()->create();
        $this->actingAs($this->coachWithLessonFor($this->customer));

        $this->post('/dashboard/swimmers', ['is_owner' => false, 'customer' => $this->customer->id, 'name' => 'Nita'])->assertSessionHasNoErrors();
        $this->get('/dashboard/swimmers')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('customers.data', 1)->where('customers.data.0.id', $this->customer->id));
        $this->post('/dashboard/swimmers', ['is_owner' => false, 'customer' => $stranger->customer_id, 'name' => 'X'])->assertForbidden();
        $this->put("/dashboard/swimmers/{$stranger->id}", ['is_owner' => false, 'name' => 'X'])->assertForbidden();
        $this->delete('/dashboard/swimmers/'.$this->customer->swimmers()->value('id'))->assertForbidden();
    }

    public function test_booking_for_a_swimmer_shows_their_name_to_staff(): void
    {
        $swimmer = Swimmer::factory()->for($this->customer)->create(['name' => 'Nita', 'birth_year' => 2022]);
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
