<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Coach;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\LessonType;
use App\Models\SessionLength;
use App\Models\Swimmer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Made-up user accounts, swimmers, lessons and enquiries for trying the dashboard on your own computer:
 * php artisan db:seed --class=TestDataSeeder
 * Running it again replaces the test data only; everything else stays. It refuses to run on the live site.
 */
class TestDataSeeder extends Seeder
{
    private const ACCOUNTS = 60;

    private const BOOKINGS = 90;

    private const FAMILY = ['Sok', 'Chan', 'Kim', 'Heng', 'Ly', 'Chea', 'Keo', 'Seng', 'Lim', 'Prak'];

    private const PARENTS = ['Dara', 'Vanna', 'Sophea', 'Rithy', 'Bopha', 'Visal', 'Sreymom', 'Kosal', 'Channary', 'Piseth', 'Maly', 'Veasna'];

    private const CHILDREN = ['Nita', 'Rotha', 'Lina', 'Panha', 'Emily', 'Vicheka', 'Sovann', 'Mealea', 'Leap', 'Kanha', 'Oudom', 'Sreyleak'];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Test data is only for your own computer.');
        }
        mt_srand(7); // the same data every time

        DB::transaction(function () {
            Booking::where('ref', 'like', 'TEST-%')->delete();
            Customer::where('provider_id', 'like', 'test-%')->delete(); // their swimmers go too
            Enquiry::where('message', 'like', 'Test enquiry:%')->delete();

            $this->accounts();
            $this->bookings();
            $this->enquiries();
            User::updateOrCreate(['username' => 'testcoach'], ['name' => 'Test Coach', 'email' => 'testcoach@aquaholic.local',
                'password' => 'password123', 'role' => 'coach', 'coach_id' => Coach::where('slug', 'puch')->value('id')]);
        });
        $this->command?->info(self::ACCOUNTS.' user accounts, '.self::BOOKINGS.' lessons and 12 enquiries added. Coach login: testcoach / password123');
    }

    private function accounts(): void
    {
        foreach (range(1, self::ACCOUNTS) as $i) {
            $name = self::FAMILY[$i % 10].' '.self::PARENTS[$i % 12];
            $digits = sprintf('%03d%03d', mt_rand(100, 999), mt_rand(100, 999));
            $customer = new Customer([
                'provider' => $i % 4 ? 'google' : 'telegram',
                'provider_id' => 'test-'.$i,
                'name' => $name,
                'photo' => $i % 3 ? $this->picture($i) : null,
                'email' => $i % 4 ? strtolower(str_replace(' ', '.', $name))."{$i}@example.com" : null,
                // the ways people write a phone number, a Telegram name, or nothing
                'contact' => [null, '012 '.substr($digits, 0, 3).' '.substr($digits, 3), '096'.$digits.'1', '+855 77 '.$digits, '@'.strtolower(self::PARENTS[$i % 12]).$i][$i % 5],
                'last_login_at' => now()->subDays(mt_rand(0, 20)),
            ]);
            $customer->created_at = now()->subDays($i * 3);
            $customer->save();

            // some have no swimmers yet, most have one or two, a few have a big family
            foreach (range(1, [0, 1, 2, 1, 3, 2, 5][$i % 7]) as $n) {
                if ($i % 7 === 0) {
                    break;
                }
                $isOwner = $n === 1 && $i % 3 === 0;
                $start = mt_rand(0, 2);
                $customer->swimmers()->create([
                    'is_owner' => $isOwner,
                    'name' => $isOwner ? $name : self::CHILDREN[($i + $n * 5) % 12].' '.self::FAMILY[$i % 10],
                    'age' => $isOwner ? mt_rand(22, 55) : mt_rand(4, 15),
                    'start_level' => Swimmer::LEVELS[$start],
                    'current_level' => Swimmer::LEVELS[mt_rand($start, 3)],
                    'notes' => Arr::get(['Nervous in deep water', 'Wants to join a race', 'Prefers mornings'], mt_rand(0, 6)),
                ]);
            }
        }
    }

    /** A drawn face in place of a Google picture. */
    private function picture(int $i): string
    {
        $color = ['f4a261', '2a9d8f', 'e76f51', '457b9d', '8e7dbe'][$i % 5];

        return 'data:image/svg+xml,'.rawurlencode("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'><rect width='40' height='40' fill='#{$color}'/><g fill='#fff'><circle cx='20' cy='15' r='7'/><circle cx='20' cy='38' r='13'/></g></svg>");
    }

    /** Past lessons are done or cancelled; coming ones wait or are confirmed. A coach never has two at the same time. */
    private function bookings(): void
    {
        $customers = Customer::with('swimmers')->where('provider_id', 'like', 'test-%')->has('swimmers')->get();
        $coachIds = Coach::where('is_active', true)->pluck('id')->all();
        $lessonIds = LessonType::pluck('id')->all();
        $lengths = SessionLength::minutes();
        $adminId = User::where('role', 'admin')->value('id');
        $notes = ['Good lesson. Practised floating and breathing.', 'Swam 10 m on their own for the first time. Next time: kicking with straight legs.', null,
            'A little tired today, so we kept it short. Work on breathing to the side.', 'Backstroke is much better. Ready to try deeper water.'];

        foreach (range(0, self::BOOKINGS - 1) as $i) {
            $day = intdiv($i, 3) - 15; // three a day, from two weeks ago
            $status = $day < 0 ? ($i % 5 ? 'done' : 'cancelled') : ['pending', 'confirmed', 'confirmed', 'pending', 'cancelled'][$i % 5];
            // half of the lessons go to the first eight accounts, so those have a longer record
            $customer = $customers[$i % 2 ? intdiv($i, 2) % 8 : $i % $customers->count()];
            $swimmer = $i % 11 ? $customer->swimmers[intdiv($i, 16) % $customer->swimmers->count()] : null; // sometimes not chosen
            Booking::create([
                'ref' => sprintf('TEST-%03d', $i + 1),
                'lesson_type_id' => $lessonIds[$i % count($lessonIds)],
                'coach_id' => $status === 'pending' && $i % 2 ? null : $coachIds[$i % count($coachIds)],
                'customer_id' => $customer->id,
                'swimmer_id' => $swimmer?->id,
                'date' => today()->addDays($day)->format('Y-m-d'),
                'start_time' => ['08:00', '10:00', '16:00'][$i % 3],
                'length' => $lengths[$i % count($lengths)],
                'location' => [null, 'Olympic pool', 'Pool at home, Toul Kork'][$i % 3],
                'status' => $status,
                'customer_name' => $customer->name,
                'contact' => $customer->contact ?? '010 555 '.sprintf('%03d', $i),
                'swimmer_age' => $swimmer?->age,
                'notes' => $i % 4 ? null : 'First lesson',
                'handled_by_id' => $status === 'pending' ? null : $adminId,
                'handled_at' => $status === 'pending' ? null : now(),
                'cancelled_by' => $status === 'cancelled' ? Booking::CANCELLED_BY[$i % 3] : null,
                'cancel_reason' => $status === 'cancelled' ? ['Feeling sick', 'Coach is away', 'Heavy rain'][$i % 3] : null,
                'report_note' => $status === 'done' ? $notes[$i % 5] : null,
                'report_approved_at' => $status === 'done' && $notes[$i % 5] && $i % 2 ? now() : null, // the others wait for an admin
            ]);
        }
    }

    private function enquiries(): void
    {
        foreach (range(1, 12) as $i) {
            Enquiry::create([
                'name' => self::FAMILY[$i % 10].' '.self::PARENTS[$i % 12],
                'contact' => '012 700 '.sprintf('%03d', $i),
                'swimmer_age' => (string) ($i + 3),
                'level' => Swimmer::LEVELS[$i % 4],
                'message' => 'Test enquiry: which day is best for a beginner?',
                'is_handled' => $i % 3 === 0,
            ]);
        }
    }
}
