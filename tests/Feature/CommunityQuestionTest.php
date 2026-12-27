<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CommunityQuestionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_a_parent_sends_only_a_question(): void
    {
        $parent = Customer::factory()->create(['name' => 'Dara', 'phone' => '012345678']);
        $this->postJson('/enquiries', ['message' => 'Which day is best?'])->assertUnauthorized();
        $this->actingAs($parent, 'customer');

        $this->postJson('/enquiries', ['message' => ' '])->assertJsonValidationErrors('message');
        $this->postJson('/enquiries', ['message' => str_repeat('a', 2001)])->assertJsonValidationErrors('message');
        $this->postJson('/enquiries', ['message' => 'Which day is best?', 'name' => 'Someone else', 'answer' => 'Mine', 'published_at' => now()])->assertCreated();

        $question = Enquiry::sole();
        $this->assertSame(['Dara', '012345678', 'Which day is best?', null, null], [$question->name, $question->contact, $question->message, $question->answer, $question->published_at]);
        $this->get('/contact')->assertInertia(fn (AssertableInertia $page) => $page->has('questions', 0));
    }

    public function test_an_admin_answers_and_decides_whether_it_is_on_the_website(): void
    {
        $question = Enquiry::create(['name' => 'Dara Sok', 'contact' => '012345678', 'message' => 'Can Nita, 5, join?']);
        $answer = fn (array $data) => $this->actingAs($this->admin)->put("/dashboard/enquiries/{$question->id}/answer", ['question' => 'Can a 5 year old join?', 'answer' => 'Yes, from age 3.', 'publish' => false, ...$data]);
        $shown = fn (int $count) => $this->get('/contact')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->has('questions', $count));

        $answer(['answer' => ''])->assertSessionHasErrors('answer');
        $answer(['question' => ''])->assertSessionHasErrors('question');
        $answer([])->assertSessionHasNoErrors();
        $this->assertTrue($question->refresh()->is_handled);
        $shown(0);

        $answer(['publish' => true])->assertSessionHasNoErrors();
        $shown(1)->assertDontSee('Dara Sok')->assertDontSee('012345678')->assertDontSee('Nita')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('questions.0', ['id' => $question->id, 'question' => 'Can a 5 year old join?', 'answer' => 'Yes, from age 3.']));
        $this->get('/dashboard/enquiries')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('enquiries.data.0.message', 'Can Nita, 5, join?')->where('enquiries.data.0.isPublished', true));

        $answer(['publish' => false]);
        $shown(0);
    }

    public function test_admins_filter_and_search_the_questions(): void
    {
        Enquiry::create(['name' => 'Dara', 'contact' => '012 345 678', 'message' => 'Which day is best?']);
        Enquiry::create(['name' => 'Sokha', 'contact' => '096 111 2222', 'message' => 'How much?', 'question' => 'How much?', 'answer' => 'See Pricing.', 'published_at' => now(), 'is_handled' => true]);
        Enquiry::create(['name' => 'Rith', 'contact' => '011 333 444', 'message' => 'Where?', 'question' => 'Where?', 'answer' => 'Toul Kork.', 'is_handled' => true]);
        $names = function (string $query): array {
            $page = $this->actingAs($this->admin)->get('/dashboard/enquiries'.$query)->assertOk()->viewData('page')['props'];

            return [collect($page['enquiries']['data'])->pluck('name')->sort()->values()->all(), array_values($page['counts'])];
        };

        $this->assertSame([['Dara', 'Rith', 'Sokha'], [3, 1, 1, 1]], $names(''));
        $this->assertSame(['Dara'], $names('?show=new')[0]);
        $this->assertSame(['Sokha'], $names('?show=published')[0]);
        $this->assertSame(['Rith'], $names('?show=handled')[0]);
        $this->assertCount(3, $names('?show=other')[0]);
        $this->assertSame([['Dara'], [1, 1, 0, 0]], $names('?search=012345678'));
        $this->assertSame(['Dara'], $names('?search='.urlencode('+855 12 345'))[0]);
        $this->assertSame(['Rith'], $names('?search=toul')[0]);
        $this->assertSame([], $names('?search=sokha&show=new')[0]);
    }

    public function test_only_admins_answer(): void
    {
        $question = Enquiry::create(['name' => 'Dara', 'message' => 'Which day is best?']);
        $data = ['question' => 'Q', 'answer' => 'A', 'publish' => true];

        $this->put("/dashboard/enquiries/{$question->id}/answer", $data)->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => 'coach']))->put("/dashboard/enquiries/{$question->id}/answer", $data)->assertForbidden();
        $this->assertNull($question->refresh()->published_at);
    }
}
