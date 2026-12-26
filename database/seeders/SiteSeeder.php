<?php

namespace Database\Seeders;

use App\Models\Coach;
use App\Models\LessonType;
use App\Models\NewsPost;
use Illuminate\Database\Seeder;

/** The content of the original HTML site (coaches-data.js, booking-data.js, news-data.js). */
class SiteSeeder extends Seeder
{
    public function run(): void
    {
        $lessons = [
            ['private', 'Private', '1:1', [30 => 20, 45 => 25, 60 => 30]],
            ['sibling', 'Sibling', '1:2', [30 => 15, 45 => 20, 60 => 25]],
            ['small-group', 'Small group', '1:3', [30 => 12, 45 => 15, 60 => 20]],
            ['group', 'Group', '1:5', [30 => 10, 45 => 12, 60 => 14]],
        ];
        foreach ($lessons as $i => [$slug, $name, $ratio, $prices]) {
            LessonType::withTrashed()->updateOrCreate(['slug' => $slug], ['name' => $name, 'ratio' => $ratio, 'prices' => $prices, 'sort_order' => $i]);
        }

        $coaches = [
            ['manith', 'Manith', 'Founder', null, null, null, null],
            ['somavattey', 'Somavattey', 'Swimming coach', '/assets/images/coaches/somavattey_profile.jpg', ['x' => 72, 'y' => 40, 'zoom' => 1.8],
                '/assets/images/coaches/somavattey_cover.jpg', ['x' => 50, 'y' => 27]],
            ['puch', 'Puch', 'Swimming coach', '/assets/images/coaches/puch.jpg', ['x' => 53, 'y' => 28, 'zoom' => 1.6],
                '/assets/images/coaches/puch_cover.jpg', ['x' => 60, 'y' => 0]],
            ['imra', 'Imra', 'Swimming coach', null, null, null, null],
        ];
        // EXAMPLE weekly hours from booking-data.js: coaches replace these with their real hours
        $hours = [
            'manith' => ['sat' => [['13:00', '16:00']]],
            'somavattey' => ['mon' => [['15:00', '18:00']], 'tue' => [['15:00', '18:00']], 'wed' => [['15:00', '18:00']],
                'thu' => [['15:00', '18:00']], 'fri' => [['15:00', '18:00']], 'sat' => [['08:00', '12:00']]],
            'puch' => ['tue' => [['16:00', '19:00']], 'thu' => [['16:00', '19:00']], 'sat' => [['08:00', '12:00']], 'sun' => [['08:00', '11:00']]],
            'imra' => ['mon' => [['16:00', '19:00']], 'wed' => [['16:00', '19:00']], 'fri' => [['16:00', '19:00']], 'sun' => [['08:00', '12:00']]],
        ];
        foreach ($coaches as $i => [$slug, $name, $role, $photo, $face, $cover, $focus]) {
            $coach = Coach::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'role' => $role, 'photo' => $photo, 'face' => $face, 'cover' => $cover, 'cover_focus' => $focus,
                'bio' => [], 'experience' => [], 'background' => [], 'qualifications' => [], 'certificates' => [], 'gallery' => [],
                'sort_order' => $i,
            ]);
            if ($coach->availabilities()->doesntExist()) {
                foreach ($hours[$slug] as $day => $blocks) {
                    foreach ($blocks as [$from, $to]) {
                        $coach->availabilities()->create(['weekday' => $day, 'start_time' => $from, 'end_time' => $to]);
                    }
                }
            }
        }

        $news = [
            ['welcome', 'Club update', 'https://images.unsplash.com/photo-1560090995-01632a28895b?auto=format&fit=crop&w=1400&q=80',
                'Swimmers training in a pool', 'Now welcoming new swimmers',
                'Children and adults can enquire about private, sibling and small-group lessons.', [
                    'Aquaholic Swim Club is welcoming enquiries from new swimmers in Phnom Penh, for children and adults alike.',
                    'Choose from private lessons, sibling lessons or small groups. Tell us a little about the swimmer, such as their age, current confidence in the water and what they would like to achieve, and we will suggest a suitable option.',
                    'Send an enquiry from our Contact page or message us on Telegram.',
                ]],
            ['water-safety-habits', 'Water safety', 'https://images.unsplash.com/photo-1530549387789-4c1017266635?auto=format&fit=crop&w=1400&q=80',
                'Swimmer in the water', 'Everyday water-safety habits',
                'Small habits help build safer confidence around water for the whole family.', [
                    'Water safety is part of every Aquaholic lesson, and a few everyday habits make a real difference outside lessons too.',
                    "Swim in supervised areas, stay within arm's reach of young or new swimmers, and agree simple rules before getting in the water.",
                    'Confidence grows step by step. Practising calm breathing and floating in lessons helps swimmers feel more in control around water.',
                ]],
            ['how-we-help-progress', 'Coaching', 'https://images.unsplash.com/photo-1519315901367-f34ff9154487?auto=format&fit=crop&w=1400&q=80',
                'Swimmer practising freestyle', 'How we help swimmers progress',
                'Clear goals let each swimmer build skills step by step, at their own pace.', [
                    'Every swimmer starts somewhere. Our coaches set clear, achievable goals so progress feels positive and structured.',
                    'Lessons focus on confidence first, then build technique, movement and water-safety skills as the swimmer is ready.',
                    'Read more about how we teach on our Programmes page.',
                ]],
        ];
        foreach ($news as $i => [$slug, $tag, $image, $alt, $title, $summary, $body]) {
            NewsPost::updateOrCreate(['slug' => $slug], compact('tag', 'image', 'alt', 'title', 'summary', 'body') + ['sort_order' => $i]);
        }
    }
}
