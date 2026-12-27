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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class BookingReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $puch;

    private User $imra;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(SiteSeeder::class);
        $this->admin = User::factory()->create(['role' => 'admin']);
        [$this->puch, $this->imra] = array_map(fn (string $slug) => User::factory()->create([
            'role' => 'coach', 'coach_id' => Coach::where('slug', $slug)->value('id'),
        ]), ['puch', 'imra']);
        $this->travelTo('2030-01-15 10:01:00'); // UTC: 17:01 in Phnom Penh, just after the lesson below
    }

    private function lesson(string $status = 'confirmed', string $start = '16:00'): Booking
    {
        return Booking::create([
            'ref' => 'A', 'lesson_type_id' => LessonType::value('id'), 'coach_id' => $this->puch->coach_id, 'date' => '2030-01-15',
            'start_time' => $start, 'length' => 60, 'status' => $status, 'customer_name' => 'Dara', 'contact' => '012345678',
        ]);
    }

    public function test_coach_can_mark_a_lesson_as_done_with_a_note_and_photos(): void
    {
        $lesson = $this->lesson();

        $this->actingAs($this->puch)->post("/dashboard/bookings/{$lesson->id}/report", [
            'note' => 'Swam 25 m without help.',
            'photos' => [['file' => UploadedFile::fake()->image('a.jpg')], ['file' => UploadedFile::fake()->image('b.png')]],
        ])->assertSessionHasNoErrors();

        $lesson->refresh();
        $this->assertSame(['done', 'Swam 25 m without help.', $this->puch->id], [$lesson->status, $lesson->report_note, $lesson->handled_by_id]);
        $this->assertCount(2, $lesson->report_photos);
        Storage::disk('local')->assertExists($lesson->reportFolder().'/'.$lesson->report_photos[0]);
        $this->assertSame(['New coach note'], $this->admin->notifications()->get()->pluck('data.title')->all());
        $this->get('/dashboard/coaches/puch/schedule?date=2030-01-15')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('calendar.bookings.0.status', 'done')->where('calendar.bookings.0.reportNote', 'Swam 25 m without help.')->has('calendar.bookings.0.reportPhotos', 2));
    }

    public function test_admin_can_mark_as_done_without_a_report_and_undo_it(): void
    {
        $lesson = $this->lesson();

        $this->actingAs($this->admin)->post("/dashboard/bookings/{$lesson->id}/report", ['note' => ''])->assertSessionHasNoErrors();
        $this->assertSame('done', $lesson->refresh()->status);
        $this->get('/dashboard/bookings?status=done')->assertInertia(fn (AssertableInertia $page) => $page->has('bookings.data', 1));

        $this->put("/dashboard/bookings/{$lesson->id}", ['status' => 'confirmed', 'coach' => 'puch'])->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $lesson->refresh()->status);
    }

    public function test_a_lesson_must_be_confirmed_and_over(): void
    {
        $lesson = $this->lesson(start: '16:30');
        $this->actingAs($this->puch)->post("/dashboard/bookings/{$lesson->id}/report")->assertSessionHasErrors('status');
        $this->assertSame('confirmed', $lesson->refresh()->status);

        $this->travelTo('2030-01-15 11:00:00');
        $lesson->update(['status' => 'pending']);
        $this->post("/dashboard/bookings/{$lesson->id}/report")->assertSessionHasErrors('status');
        $this->actingAs($this->admin)->put("/dashboard/bookings/{$lesson->id}", ['status' => 'done'])->assertSessionHasErrors('status');
        $this->assertSame('pending', $lesson->refresh()->status);
    }

    public function test_report_can_be_edited_and_removed_photos_are_deleted(): void
    {
        $lesson = $this->lesson('done');
        $url = "/dashboard/bookings/{$lesson->id}/report";
        $this->actingAs($this->puch)->post($url, ['photos' => [['file' => UploadedFile::fake()->image('a.jpg')], ['file' => UploadedFile::fake()->image('b.jpg')]]]);
        [$first, $second] = $lesson->refresh()->report_photos;

        $this->post($url, ['note' => 'Better', 'photos' => [['image' => $url.'/'.$second], ['image' => $url.'/not-ours.jpg']]])->assertSessionHasNoErrors();

        $this->assertSame([$second], $lesson->refresh()->report_photos);
        Storage::disk('local')->assertMissing($lesson->reportFolder().'/'.$first);
        Storage::disk('local')->assertExists($lesson->reportFolder().'/'.$second);
        $this->assertSame(['New coach note'], $this->admin->notifications()->get()->pluck('data.title')->all()); // changing photos is not announced

        $this->actingAs($this->admin)->delete("/dashboard/bookings/{$lesson->id}");
        Storage::disk('local')->assertMissing($lesson->reportFolder().'/'.$second);
    }

    /** What the user reads under this lesson on their own page. */
    private function noteForUser(Customer $customer): ?string
    {
        $this->app['auth']->guard('customer')->setUser($customer);
        $note = $this->get('/account')->viewData('page')['props']['bookings'][0]['note'];
        $this->app['auth']->shouldUse('web');

        return $note;
    }

    public function test_the_user_sees_a_coachs_note_only_after_an_admin_approves_it(): void
    {
        config(['inertia.ssr.enabled' => false]);
        $customer = Customer::factory()->create();
        $lesson = $this->lesson();
        $lesson->update(['customer_id' => $customer->id]);
        $url = "/dashboard/bookings/{$lesson->id}/report";

        // the coach can't approve, not even by asking for it
        $this->actingAs($this->puch)->post($url, ['note' => 'Good lessn.', 'approve' => 1])->assertSessionHasNoErrors();
        $this->assertNull($this->noteForUser($customer));
        $notice = $this->admin->notifications()->sole();
        $this->assertSame(['Coach note to approve', "/dashboard/bookings?status=notes&note={$lesson->id}"], [$notice->data['title'], $notice->data['url']]);
        $this->actingAs($this->admin)->get($notice->data['url'])->assertInertia(fn (AssertableInertia $page) => $page
            ->where('openNote', $lesson->id)->has('bookings.data', 1)->where('bookings.data.0.noteStatus', 'waiting')->where('notesWaiting', 1));

        // saving a correction does not send it; approving does
        $this->post($url, ['note' => 'Good lesson.', 'approve' => 0]);
        $this->assertNull($this->noteForUser($customer));
        $this->actingAs($this->admin)->post($url, ['note' => 'Good lesson!', 'approve' => 1])->assertSessionHas('success', 'Note approved. The parent can see it now.');
        $this->assertSame('Good lesson!', $this->noteForUser($customer));
        $this->actingAs($this->admin)->get('/dashboard/bookings?status=notes')->assertInertia(fn (AssertableInertia $page) => $page->has('bookings.data', 0));

        // a coach's later change waits again, saving without a change does not
        $this->actingAs($this->puch)->post($url, ['note' => 'Good lesson!']);
        $this->assertSame('Good lesson!', $this->noteForUser($customer));
        $this->actingAs($this->puch)->post($url, ['note' => 'Changed']);
        $this->assertNull($this->noteForUser($customer));
        $this->assertCount(2, $this->admin->notifications()->get());

        // an admin can take an approved note back
        $this->actingAs($this->admin)->post($url, ['note' => 'Changed', 'approve' => 1]);
        $this->assertSame('Changed', $this->noteForUser($customer));
        $this->actingAs($this->admin)->post($url, ['note' => 'Changed', 'approve' => 0]);
        $this->assertNull($this->noteForUser($customer));
    }

    public function test_a_note_without_a_user_account_does_not_wait_for_approval(): void
    {
        $lesson = $this->lesson();

        $this->actingAs($this->puch)->post("/dashboard/bookings/{$lesson->id}/report", ['note' => 'Fine.']);

        $this->assertNull($lesson->refresh()->noteStatus());
        $this->assertSame(0, Booking::noteWaiting()->count());
    }

    public function test_only_admins_and_the_lessons_coach_can_report_or_see_photos(): void
    {
        $lesson = $this->lesson();
        $url = "/dashboard/bookings/{$lesson->id}/report";
        $this->actingAs($this->imra)->post($url)->assertForbidden();
        $this->actingAs($this->puch)->post($url, ['photos' => [['file' => UploadedFile::fake()->image('a.jpg')]]]);
        $photo = $url.'/'.$lesson->refresh()->report_photos[0];

        $this->get($photo)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get($url.'/other.jpg')->assertNotFound();
        $this->put("/dashboard/bookings/{$lesson->id}", ['status' => 'confirmed'])->assertForbidden();
        $this->actingAs($this->admin)->get($photo)->assertOk();
        $this->actingAs($this->imra)->get($photo)->assertForbidden();
        $this->post('/logout');
        $this->get($photo)->assertRedirect('/login');
    }

    public function test_files_that_are_not_images_are_refused(): void
    {
        $lesson = $this->lesson();

        $this->actingAs($this->puch)->post("/dashboard/bookings/{$lesson->id}/report", [
            'photos' => [['file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]],
        ])->assertSessionHasErrors('photos.0.file');
        $this->assertSame('confirmed', $lesson->refresh()->status);
    }

    public function test_the_coach_of_the_next_lesson_sees_the_swimmers_history(): void
    {
        $swimmer = Swimmer::factory()->create(['notes' => 'Afraid of deep water']);
        $lesson = fn (string $ref, array $more) => Booking::create(['ref' => $ref, 'lesson_type_id' => LessonType::value('id'), 'coach_id' => $this->puch->coach_id,
            'customer_id' => $swimmer->customer_id, 'swimmer_id' => $swimmer->id, 'date' => '2030-01-10', 'start_time' => '16:00', 'length' => 60,
            'customer_name' => 'Parent', 'contact' => '012345678', 'status' => 'done', ...$more]);
        $first = $lesson('A', ['report_note' => 'Work on breathing.', 'report_photos' => ['a.jpg']]); // no admin has approved the note
        Storage::disk('local')->put($first->reportFolder().'/a.jpg', 'x');
        $lesson('B', ['date' => '2030-01-12']);
        $lesson('C', ['date' => '2030-01-13', 'status' => 'cancelled', 'report_note' => 'Hidden']);
        $lesson('D', ['swimmer_id' => Swimmer::factory()->create()->id, 'report_note' => 'Another swimmer']);
        $photo = "/dashboard/bookings/{$first->id}/report/a.jpg";
        $this->actingAs($this->imra)->get($photo)->assertForbidden();

        // imra stands in for puch
        $next = $lesson('E', ['date' => '2030-01-20', 'coach_id' => $this->imra->coach_id, 'status' => 'confirmed']);
        $url = "/dashboard/bookings/{$next->id}/history";
        $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->where('lessons.0.lessonsBefore', 2));
        $response = $this->getJson($url)->assertOk()->assertJsonCount(2, 'lessons')->assertJsonPath('staffNote', 'Afraid of deep water')
            ->assertJsonPath('lessons.0.note', null)->assertJsonPath('lessons.1.note', 'Work on breathing.')->assertJsonPath('lessons.1.photos', [$photo]);
        $this->assertStringNotContainsString('price', $response->content());
        $this->assertStringNotContainsString('pay', $response->content());
        $this->get($photo)->assertOk();

        $this->actingAs($this->puch)->getJson($url)->assertForbidden();
        $this->actingAs($this->admin)->getJson($url)->assertOk();

        // only while that lesson is still to come
        $next->update(['status' => 'cancelled']);
        $this->actingAs($this->imra)->getJson($url)->assertForbidden();
        $this->get($photo)->assertForbidden();
    }

    public function test_no_history_for_a_swimmers_first_lesson(): void
    {
        $this->lesson()->update(['date' => '2030-01-20']);

        $this->actingAs($this->puch)->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->where('lessons.0.lessonsBefore', 0));
        $this->getJson('/dashboard/bookings/'.Booking::sole()->id.'/history')->assertNotFound();
    }
}
