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

    public function test_admin_can_add_and_remove_extra_news_photos(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post('/dashboard/news', [
            'title' => 'Gala day',
            'summary' => 'Our swimmers had a great day.',
            'body' => "First paragraph.\n\nSecond paragraph.",
            'new_gallery' => [
                ['file' => UploadedFile::fake()->image('one.jpg'), 'caption' => 'Warm-up'],
                ['file' => UploadedFile::fake()->image('two.jpg'), 'caption' => 'Medals'],
            ],
        ])->assertRedirect('/dashboard/news');

        $post = NewsPost::where('title', 'Gala day')->firstOrFail();
        $this->createdFiles = collect($post->gallery)->pluck('image')->all();

        $this->assertCount(2, $post->gallery);
        $this->assertSame(['Warm-up', 'Medals'], collect($post->gallery)->pluck('caption')->all());
        foreach ($post->gallery as $photo) {
            $this->assertStringStartsWith('/uploads/news/gallery/', $photo['image']);
            $this->assertFileExists(public_path(ltrim($photo['image'], '/')));
        }

        [$kept, $removed] = $post->gallery;
        $this->actingAs($admin)->post('/dashboard/news/'.$post->id, [
            '_method' => 'put',
            'title' => 'Gala day',
            'summary' => 'Our swimmers had a great day.',
            'body' => 'First paragraph.',
            'gallery' => [['image' => $kept['image'], 'caption' => 'Warm-up laps']],
        ])->assertRedirect('/dashboard/news');

        $post->refresh();
        $this->assertSame([['image' => $kept['image'], 'caption' => 'Warm-up laps']], $post->gallery);
        $this->assertFileDoesNotExist(public_path(ltrim($removed['image'], '/')));
        $this->assertSame($post->gallery, $post->toPublicArray()['gallery']);
    }

    public function test_coach_cannot_change_news(): void
    {
        $coach = User::factory()->create(['role' => 'coach']);

        $this->actingAs($coach)->post('/dashboard/news', [
            'title' => 'Not allowed', 'summary' => 'x', 'body' => 'x',
        ])->assertForbidden();
    }
}
