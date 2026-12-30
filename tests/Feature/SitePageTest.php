<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\SitePage;
use App\Models\User;
use App\Support\SiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SitePageTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $createdFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $path) {
            File::delete(public_path(ltrim($path, '/')));
        }
        parent::tearDown();
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    /**
     * The editor's current values for a page, sent back as the form would send them.
     *
     * @return array<string, mixed>
     */
    private function formContent(string $page): array
    {
        $content = SiteContent::editorValues($page);
        foreach (SiteContent::pages()[$page]['sections'] as $sectionKey => $section) {
            foreach ($section['fields'] as $fieldKey => $field) {
                $value = $content[$sectionKey][$fieldKey];
                $content[$sectionKey][$fieldKey] = match ($field['type']) {
                    'image' => $value ? ['image' => $value] : [],
                    'images' => array_map(fn (string $image) => ['image' => $image], $value),
                    'list' => array_map(fn (array $item) => collect($item)
                        ->map(fn ($v, $k) => ($field['fields'][$k]['type'] === 'image') ? ($v ? ['image' => $v] : []) : $v)
                        ->all(), $value),
                    default => $value,
                };
            }
        }

        return $content;
    }

    public function test_admin_can_open_the_editor_for_every_page(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/dashboard/website')->assertOk();
        foreach (array_keys(SiteContent::pages()) as $page) {
            $this->actingAs($admin)->get('/dashboard/website/'.$page)->assertOk();
        }
        $this->actingAs($admin)->get('/dashboard/website/not-a-page')->assertNotFound();
    }

    public function test_coach_cannot_edit_website_pages(): void
    {
        $coach = User::factory()->create(['role' => 'coach']);

        $this->actingAs($coach)->get('/dashboard/website')->assertForbidden();
        $this->actingAs($coach)->put('/dashboard/website/home', ['content' => []])->assertForbidden();
    }

    public function test_pages_show_the_original_text_until_edited(): void
    {
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('home')
            ->where('content.hero.title', 'More than swimming.')
            ->where('content.facts.items.0.title', 'All ages')
            ->has('content.hero.slides', 3)
            ->where('site.content.social.telegram', 'https://t.me/aquaholicswimclub'));
    }

    public function test_saved_text_and_khmer_show_on_the_website(): void
    {
        $content = $this->formContent('home');
        $content['hero']['title'] = ['en' => 'Swim with us.', 'km' => 'ហែលទឹកជាមួយយើង'];
        $content['welcome']['points'] = ['en' => "First point\nSecond point", 'km' => "ចំណុចទីមួយ\nចំណុចទីពីរ"];
        $content['facts']['items'][] = ['title' => ['en' => 'Small groups', 'km' => ''], 'text' => ['en' => 'Up to five', 'km' => '']];

        $this->actingAs($this->admin())->put('/dashboard/website/home', ['content' => $content])->assertRedirect();

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('content.hero.title', 'Swim with us.')
            ->where('content.welcome.points', ['First point', 'Second point'])
            ->has('content.facts.items', 5)
            ->where('content.facts.items.4.title', 'Small groups')
            ->where('translations', fn ($translations) => $translations['Swim with us.'] === 'ហែលទឹកជាមួយយើង'
                && $translations['Second point'] === 'ចំណុចទីពីរ'));
    }

    public function test_the_note_under_the_prices_is_also_on_bookings_and_receipts(): void
    {
        $content = $this->formContent('pricing');
        $content['prices']['note'] = $note = ['en' => 'You pay the pool entry fees.', 'km' => 'អ្នកបង់ថ្លៃអាងហែលទឹក។'];
        $this->actingAs($admin = $this->admin())->put('/dashboard/website/pricing', ['content' => $content])->assertSessionHasNoErrors();

        $this->get('/dashboard/bookings')->assertInertia(fn (AssertableInertia $page) => $page->where('lessonNote', $note)); // for the pictures they send
        auth('web')->logout();
        $this->actingAs(Customer::factory()->create(), 'customer');
        foreach (['/book', '/account'] as $url) {
            $this->get($url)->assertInertia(fn (AssertableInertia $page) => $page->where('lessonNote', $note));
        }

        $content['prices']['note'] = ['en' => '', 'km' => ''];
        $this->actingAs($admin, 'web')->put('/dashboard/website/pricing', ['content' => $content])->assertSessionHasNoErrors();
        $this->get('/book')->assertInertia(fn (AssertableInertia $page) => $page->where('lessonNote.en', '')); // nothing to show
    }

    public function test_slideshow_pictures_can_be_uploaded_and_removed(): void
    {
        $admin = $this->admin();
        $content = $this->formContent('home');
        $content['hero']['slides'] = [['file' => UploadedFile::fake()->image('pool.jpg', 1600, 900)], ...$content['hero']['slides']];

        $this->actingAs($admin)->put('/dashboard/website/home', ['content' => $content])->assertRedirect();

        $slides = SiteContent::forSite('home')['content']['hero']['slides'];
        $this->createdFiles = [$slides[0]];
        $this->assertCount(4, $slides);
        $this->assertStringStartsWith('/uploads/pages/home/', $slides[0]);
        $this->assertFileExists(public_path(ltrim($slides[0], '/')));

        $content = $this->formContent('home');
        array_shift($content['hero']['slides']);
        $this->actingAs($admin)->put('/dashboard/website/home', ['content' => $content])->assertRedirect();

        $this->assertCount(3, SiteContent::forSite('home')['content']['hero']['slides']);
        $this->assertFileDoesNotExist(public_path(ltrim($slides[0], '/')));
    }

    public function test_social_links_must_be_full_links(): void
    {
        $content = $this->formContent('site');
        $content['social']['facebook'] = 'facebook dot com';

        $this->actingAs($this->admin())->put('/dashboard/website/site', ['content' => $content])
            ->assertSessionHasErrors('content.social.facebook');
        $this->assertNull(SitePage::where('key', 'site')->first());
    }

    public function test_social_links_can_be_changed_and_emptied(): void
    {
        $content = $this->formContent('site');
        $content['social'] = ['facebook' => 'https://facebook.com/aquaholic', 'instagram' => '', 'tiktok' => '', 'telegram' => ''];

        $this->actingAs($this->admin())->put('/dashboard/website/site', ['content' => $content])->assertSessionHasNoErrors();

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('site.content.social', [
                'facebook' => 'https://facebook.com/aquaholic', 'instagram' => '', 'tiktok' => '', 'telegram' => '',
            ]));
    }

    public function test_new_picture_sent_apart_from_the_fields_is_saved(): void
    {
        // a browser sends a new picture only as a file part, with no other field for that entry
        $content = $this->formContent('home');
        $files = ['content' => ['hero' => ['slides' => [3 => ['file' => UploadedFile::fake()->image('new.jpg')]]]]];

        SiteContent::save('home', Request::create('/dashboard/website/home', 'PUT', ['content' => $content], [], $files));

        $slides = SiteContent::forSite('home')['content']['hero']['slides'];
        $this->createdFiles = [end($slides)];
        $this->assertCount(4, $slides);
        $this->assertStringStartsWith('/uploads/pages/home/', $slides[3]);
    }
}
