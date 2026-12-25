<?php

namespace Tests\Feature;

use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class NewsGalleryTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function postFields(array $extra = []): array
    {
        return ['title' => 'Gala day', 'summary' => 'Our swimmers had a great day.', 'body' => 'First paragraph.', ...$extra];
    }

    public function test_admin_can_add_several_photos_and_the_first_is_the_main_one(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post('/dashboard/news', $this->postFields([
            'photos' => [
                ['file' => UploadedFile::fake()->image('one.jpg')],
                ['file' => UploadedFile::fake()->image('two.jpg')],
                ['file' => UploadedFile::fake()->image('three.jpg')],
            ],
        ]))->assertRedirect('/dashboard/news');

        $post = NewsPost::where('title', 'Gala day')->firstOrFail();
        $all = [$post->image, ...collect($post->gallery)->pluck('image')];
        $this->createdFiles = $all;

        $this->assertCount(3, $all);
        foreach ($all as $path) {
            $this->assertStringStartsWith('/uploads/news/', $path);
            $this->assertFileExists(public_path(ltrim($path, '/')));
        }
    }

    public function test_admin_can_reorder_and_remove_photos(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post('/dashboard/news', $this->postFields([
            'photos' => [
                ['file' => UploadedFile::fake()->image('one.jpg')],
                ['file' => UploadedFile::fake()->image('two.jpg')],
                ['file' => UploadedFile::fake()->image('three.jpg')],
            ],
        ]));
        $post = NewsPost::where('title', 'Gala day')->firstOrFail();
        [$first, $second, $third] = [$post->image, ...collect($post->gallery)->pluck('image')];
        $this->createdFiles = [$first, $second, $third];

        $this->actingAs($admin)->post('/dashboard/news/'.$post->id, $this->postFields([
            '_method' => 'put',
            'photos' => [['image' => $third], ['image' => $first]],
        ]))->assertRedirect('/dashboard/news');

        $post->refresh();
        $this->assertSame($third, $post->image);
        $this->assertSame([['image' => $first, 'caption' => '']], $post->gallery);
        $this->assertFileDoesNotExist(public_path(ltrim($second, '/')));
    }

    public function test_photos_from_elsewhere_are_ignored(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post('/dashboard/news', $this->postFields([
            'photos' => [['image' => '/uploads/coaches/someone-else.jpg']],
        ]))->assertRedirect('/dashboard/news');

        $post = NewsPost::where('title', 'Gala day')->firstOrFail();
        $this->assertNull($post->image);
        $this->assertSame([], $post->gallery);
    }

    public function test_coach_cannot_change_news(): void
    {
        $coach = User::factory()->create(['role' => 'coach']);

        $this->actingAs($coach)->post('/dashboard/news', $this->postFields())->assertForbidden();
    }

    public function test_khmer_story_text_is_kept_whole(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $first = 'ការហែលទឹកលើសពីកីឡា។ វាជាជំនាញជីវិត។';
        $second = 'យើងជួយអ្នកហែលទឹកគ្រប់វ័យ។';

        $this->actingAs($admin)->post('/dashboard/news', $this->postFields(['body' => $first."\n\n".$second]))->assertRedirect('/dashboard/news');

        $this->assertSame([$first, $second], NewsPost::where('title', 'Gala day')->firstOrFail()->body);
    }
}
