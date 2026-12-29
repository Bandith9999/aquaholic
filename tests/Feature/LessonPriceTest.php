<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\LessonType;
use App\Models\PaymentSetting;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class LessonPriceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    /** @return array<string, mixed> the table as the dashboard form sends it */
    private function table(): array
    {
        return $this->actingAs($this->admin)->get('/dashboard/prices')->inertiaProps();
    }

    /** @param  array<string, mixed>  $table */
    private function save(array $table): TestResponse
    {
        return $this->actingAs($this->admin)->put('/dashboard/prices', [
            'lengths' => $table['lengths'], 'lessons' => $table['lessons'], 'removed' => $table['removed'] ?? [],
        ]);
    }

    /** New total prices are only saved when they have an ABA link. */
    private function addLinks(int ...$totals): void
    {
        $payment = PaymentSetting::current();
        $payment->links += array_fill_keys($totals, ['link' => 'https://pay.ababank.com/new', 'id' => 'TESTID123456']);
        $payment->save();
    }

    public function test_saving_unchanged_keeps_the_prices(): void
    {
        $before = LessonType::orderBy('id')->get()->map->only(['name', 'ratio', 'prices', 'sort_order'])->all();

        $this->save($this->table())->assertSessionHasNoErrors();

        $this->assertEquals($before, LessonType::orderBy('id')->get()->map->only(['name', 'ratio', 'prices', 'sort_order'])->all());
    }

    public function test_added_and_moved_lessons_show_on_the_pricing_page(): void
    {
        $table = $this->table();
        $new = ['id' => null, 'name' => 'Baby swim', 'name_km' => 'ហែលទឹកទារក', 'swimmers' => 4, 'prices' => [11, 16, 21]];
        $table['lessons'] = [$new, ...array_reverse($table['lessons'])];
        $this->addLinks(44, 64, 84);

        $this->save($table)->assertSessionHasNoErrors();

        $this->get('/pricing')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('lessons', 5)
            ->where('lessons.0.name', 'Baby swim')->where('lessons.0.ratio', '1:4')->where('lessons.0.prices.45', 16)
            ->where('lessons.1.id', 'group')->where('lessons.4.id', 'private')
            ->where('translations', fn ($translations) => $translations['Baby swim'] === 'ហែលទឹកទារក'));
    }

    public function test_session_lengths_can_be_added_changed_and_removed(): void
    {
        $table = $this->table();
        $table['lengths'] = [['minutes' => 90, 'discount' => 25], $table['lengths'][1]];
        $table['lessons'] = array_map(fn (array $l) => [...$l, 'prices' => [40, $l['prices'][1]]], $table['lessons']);
        $this->addLinks(80, 120, 200);

        $this->save($table)->assertSessionHasNoErrors();

        $this->get('/pricing')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('lengths', [45, 90])->where('packageDiscounts', ['45' => 15, '90' => 25])
            ->where('lessons.0.prices', ['45' => 25, '90' => 40]));
        $this->travelTo('2030-01-10');
        $request = ['lesson_type' => 'private', 'date' => '2030-01-15', 'start' => '16:00', 'coach' => 'puch', 'name' => 'Dara', 'swimmer_name' => 'Dara', 'contact' => '012'];
        $this->sendAsUser('/bookings', [...$request, 'ref' => 'AQ-300115-AAA', 'length' => 90])->assertCreated();
        $this->sendAsUser('/bookings', [...$request, 'ref' => 'AQ-300115-BBB', 'length' => 30])->assertJsonValidationErrors('length');
    }

    public function test_deleted_lesson_leaves_the_website_but_its_bookings_stay(): void
    {
        $private = LessonType::where('slug', 'private')->first();
        $booking = Booking::create(['ref' => 'A', 'lesson_type_id' => $private->id, 'date' => '2030-01-15', 'start_time' => '16:00',
            'length' => 60, 'customer_name' => 'Dara', 'contact' => '012']);
        $table = $this->table();
        array_shift($table['lessons']);
        $table['removed'] = [$private->id];

        $this->save($table)->assertSessionHasNoErrors();

        $this->get('/pricing')->assertInertia(fn (AssertableInertia $page) => $page->has('lessons', 3)->where('lessons.0.id', 'sibling'));
        $this->assertSame('Private 1:1', $booking->refresh()->toDashboardArray(true)['lesson']);
        $this->sendAsUser('/bookings', ['ref' => 'AQ-300115-AAA', 'lesson_type' => 'private', 'length' => 60, 'date' => '2030-01-15',
            'start' => '16:00', 'coach' => 'puch', 'name' => 'Dara', 'swimmer_name' => 'Dara', 'contact' => '012'])->assertJsonValidationErrors('lesson_type');
    }

    public function test_incomplete_or_impossible_tables_are_refused(): void
    {
        $table = $this->table();

        $missing = $table;
        $missing['lessons'][0]['prices'][1] = '';
        $this->save($missing)->assertSessionHasErrors('lessons.0.prices.1');

        $twice = $table;
        $twice['lengths'][1]['minutes'] = 30;
        $this->save($twice)->assertSessionHasErrors('lengths.1.minutes');

        $negative = $table;
        $negative['lengths'][0]['discount'] = 101; // Group is $10 for 30 min
        $this->save($negative)->assertSessionHasErrors('lengths');

        $this->save([...$table, 'lessons' => []])->assertSessionHasErrors('lessons');
    }
}
