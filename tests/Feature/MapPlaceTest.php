<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\LessonType;
use App\Support\MapPlace;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MapPlaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        Http::preventStrayRequests();
    }

    #[DataProvider('links')]
    public function test_the_place_is_read_from_the_link(?string $location, ?string $name): void
    {
        $this->assertSame($name, MapPlace::name($location));
        Http::assertNothingSent();
    }

    /** @return array<string, array{?string, ?string}> */
    public static function links(): array
    {
        $maps = 'https://www.google.com/maps';

        return [
            'place and district' => [$maps.'/place/Sofitel+Hotel,+Chamkar+Mon,+Phnom+Penh/@11.5,104.9,17z/data=!4m6', 'Sofitel Hotel, Chamkar Mon'],
            'without the city' => [$maps.'/place/Electrical+Substation,+Phnom+Penh/@11.5,104.9,17z', 'Electrical Substation'],
            'full address' => [$maps.'?q=Olympic+Pool,+St+274,+Khan+7+Makara,+Phnom+Penh+120307,+Cambodia&ftid=0x1', 'Olympic Pool, 7 Makara'],
            'city already in the name' => [$maps.'/place/Sofitel+Phnom+Penh+Phokeethra,+26+Old+August+Site,+Phnom+Penh+12301', 'Sofitel Phnom Penh Phokeethra'],
            'only a name' => [$maps.'/place/Olympic+Pool/@11.5,104.9,17z', 'Olympic Pool'],
            'Khmer' => [$maps.'/place/'.rawurlencode('អាងហែលទឹក').'/@11.5,104.9', 'អាងហែលទឹក'],
            'search' => ['https://maps.google.com/?q=Olympic+Pool', 'Olympic Pool'],
            'text and link' => ['Gate B '.$maps.'/place/Olympic+Pool/', 'Olympic Pool'],
            'plus code' => [$maps.'/place/GWHH%2B2Q+Phnom+Penh/', null],
            'another spelling' => [$maps.'/place/Sofitel+Hotel,+Chomkamon/', 'Sofitel Hotel, Chomkamon'],
            'Khmer district' => [$maps.'/place/'.rawurlencode('អាងហែលទឹក, ខណ្ឌចំការមន, ភ្នំពេញ').'/', 'អាងហែលទឹក, ចំការមន'],
            'only a position' => [$maps.'?q=11.5564,104.9282', null],
            'degrees' => [$maps.'/place/'.rawurlencode('11°33\'23.0"N 104°55\'41.5"E').'/', null],
            'no link' => ['Pool at home, Toul Kork', null],
            'other website' => ['https://example.com/maps/place/Olympic+Pool', null],
            'looks like Google' => ['https://www.google.com.example.com/maps/place/Olympic+Pool', null],
            'empty' => [null, null],
        ];
    }

    public function test_a_short_link_is_followed_when_the_location_is_saved(): void
    {
        Http::fake(['maps.app.goo.gl/abc123' => Http::response('', 302, ['Location' => 'https://www.google.com/maps/place/Sofitel+Hotel,+Chamkar+Mon/@11.5,104.9,17z'])]);
        $booking = Booking::create(['ref' => 'A', 'date' => '2030-01-15', 'start_time' => '16:00', 'length' => 60, 'status' => 'pending', 'customer_name' => 'Dara', 'contact' => '012345678', 'lesson_type_id' => LessonType::value('id'),
            'location' => 'https://maps.app.goo.gl/abc123']);
        $this->assertSame('Sofitel Hotel, Chamkar Mon', $booking->refresh()->toDashboardArray(false)['placeName']);

        $booking->update(['status' => 'confirmed']); // not asked again
        Http::assertSentCount(1);

        $booking->update(['location' => 'Olympic pool']);
        $this->assertNull($booking->refresh()->place_name);
    }

    public function test_a_short_link_never_opens_another_website_and_may_fail(): void
    {
        Http::fake(['maps.app.goo.gl/away' => Http::response('', 302, ['Location' => 'http://127.0.0.1/maps/place/Secret']),
            'maps.app.goo.gl/down' => fn () => throw new ConnectionException('timeout'), 'maps.app.goo.gl/gone' => Http::response('', 404)]);

        foreach (['away', 'down', 'gone'] as $path) {
            $this->assertNull(MapPlace::name('https://maps.app.goo.gl/'.$path));
        }
        $this->assertNull(MapPlace::name('https://maps.app.goo.gl.example.com/abc'));
        Http::assertSentCount(2); // away and gone; the failed one is not recorded
    }
}
