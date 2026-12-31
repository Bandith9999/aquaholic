<?php

namespace Tests\Feature;

use App\Http\Middleware\CountVisit;
use App\Models\Coach;
use App\Models\SiteVisit;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SiteVisitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        $this->withoutDefer();
        config(['inertia.ssr.enabled' => false]);
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone)');
        $this->travelTo('2030-01-15 03:00');
    }

    private function asVisitor(): string
    {
        $visitor = (string) Str::ulid();
        $this->withCredentials()->withCookie(CountVisit::COOKIE, $visitor);

        return $visitor;
    }

    public function test_a_new_visitor_gets_a_code_and_is_counted(): void
    {
        $cookie = $this->get('/')->assertOk()->getCookie(CountVisit::COOKIE);

        $this->assertSame([['home', $cookie->getValue(), 1]], SiteVisit::all()->map(fn (SiteVisit $visit) => [$visit->page, $visit->visitor, $visit->hits])->all());
    }

    public function test_the_same_visitor_has_one_row_for_a_page_and_day(): void
    {
        $visitor = $this->asVisitor();
        $this->get('/');
        $this->get('/');
        $this->get('/pricing');
        $this->travelTo('2030-01-15 18:00'); // already the 16th in Phnom Penh
        $this->get('/');

        $this->assertSame(['2030-01-15 home 2', '2030-01-15 pricing 1', '2030-01-16 home 1'],
            SiteVisit::where('visitor', $visitor)->orderBy('id')->get()->map(fn (SiteVisit $visit) => substr($visit->date, 0, 10)." {$visit->page} {$visit->hits}")->all());
    }

    public function test_staff_bots_and_pages_loaded_ahead_do_not_count(): void
    {
        $this->withHeader('Purpose', 'prefetch')->get('/')->assertOk();
        $this->flushHeaders()->withHeader('User-Agent', 'Googlebot/2.1')->get('/')->assertOk()->assertCookieMissing(CountVisit::COOKIE);
        $this->withHeader('User-Agent', 'Mozilla/5.0')->actingAs(User::factory()->create(['role' => 'admin']), 'web')->get('/')->assertOk();

        $this->assertSame(0, SiteVisit::count());
    }

    public function test_one_address_cannot_fill_the_table_without_cookies(): void
    {
        foreach (range(1, 65) as $ignored) {
            $this->get('/about')->assertOk();
        }

        $this->assertSame(60, SiteVisit::count());
    }

    public function test_a_coach_profile_counts_each_person_once_a_day(): void
    {
        $url = '/coaches/puch/view';
        $this->asVisitor();
        $this->postJson($url)->assertExactJson(['views' => 1]);
        $this->postJson($url)->assertExactJson(['views' => 1]);
        $this->asVisitor();
        $this->postJson($url)->assertExactJson(['views' => 2]);
        $this->travel(1)->days();
        $this->postJson($url)->assertExactJson(['views' => 3]);
        $this->postJson('/coaches/manith/view')->assertExactJson(['views' => 1]);

        // staff see the number without adding to it
        $this->actingAs(User::factory()->create(['role' => 'admin']), 'web')->postJson($url)->assertExactJson(['views' => 3]);
    }

    public function test_a_hidden_coach_and_a_visitor_without_a_code_are_not_counted(): void
    {
        $this->postJson('/coaches/puch/view')->assertExactJson(['views' => 0]);

        $this->asVisitor();
        Coach::where('slug', 'puch')->update(['is_active' => false]);
        $this->postJson('/coaches/puch/view')->assertNotFound();
        $this->assertSame(0, SiteVisit::count());
    }
}
