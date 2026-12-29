<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\LessonType;
use App\Models\PaymentSetting;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaymentSettingTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_LINK = 'https://pay.ababank.com/oRF8/newlink1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SiteSeeder::class);
        config(['inertia.ssr.enabled' => false]);
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    /** ABA sends visitors of this link on to an address with these details. */
    private function abaSays(string $link, ?string $amount = '22.0', string $account = '003481801', string $id = 'NEWID1234567'): void
    {
        Http::fake([$link => Http::response('', 301, ['Location' => 'https://link.payway.com.kh/aba?'.http_build_query(array_filter(['id' => $id, 'amount' => $amount, 'acc' => $account]))])]);
    }

    /** @return array<string, mixed> */
    private function shown(): array
    {
        return $this->get('/dashboard/prices')->inertiaProps('payment');
    }

    /** @param  array<string, string>  $account */
    private function saveOne(int $amount, ?string $link, array $account = []): TestResponse
    {
        return $this->post('/dashboard/prices/payment', ['name' => 'OWN MANITH', 'account' => '003481801', ...$account, 'rows' => [['amount' => $amount, 'link' => $link]]]);
    }

    /** @return array<string, mixed> */
    private function toPay(int $amount): array
    {
        return (new Booking)->forceFill(['ref' => 'A', 'status' => 'unpaid', 'price' => $amount, 'date' => '2030-01-15', 'start_time' => '16:00', 'length' => 30])->toPay();
    }

    public function test_the_table_has_a_row_with_a_link_and_qr_for_each_total_price(): void
    {
        $shown = $this->shown();

        $this->assertSame([20, 25, 30, 36, 40, 45, 50, 60, 70], array_column($shown['rows'], 'amount'));
        $this->assertSame(['Private 60 min', 'Sibling 30 min'], $shown['rows'][2]['lessons']);
        $this->assertSame(config('aquaholic.payment.links.30'), $shown['links'][30]['link']);
        $this->assertCount(9, array_unique(array_column($shown['links'], 'qr')));

        $rows = array_map(fn (array $row) => ['amount' => $row['amount'], 'link' => $shown['links'][$row['amount']]['link']], $shown['rows']);
        $this->post('/dashboard/prices/payment', ['name' => $shown['name'], 'account' => '003 481 801', 'rows' => $rows])->assertSessionHasNoErrors();
        $this->assertEquals($shown, $this->shown());
        Http::assertNothingSent(); // nothing new to look up
    }

    public function test_only_a_link_is_needed_and_the_qr_follows_it(): void
    {
        $this->abaSays(self::NEW_LINK);

        $this->saveOne(22, ' '.self::NEW_LINK.' ')->assertSessionHasNoErrors(); // before the new price is saved

        $this->assertSame(['link' => self::NEW_LINK, 'id' => 'NEWID1234567'], PaymentSetting::sole()->links[22]);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $this->shown()['links'][22]['qr']);
        $this->assertSame([self::NEW_LINK, $this->shown()['links'][22]['qr']], [$this->toPay(22)['link'], $this->toPay(22)['qr']]);
        $this->assertSame(config('aquaholic.payment.links.20'), $this->toPay(20)['link']); // the others stay
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === self::NEW_LINK);

        $this->saveOne(22, '')->assertSessionHasNoErrors();
        $this->assertSame([null, null], [$this->toPay(22)['link'], $this->toPay(22)['qr']]);
    }

    public function test_a_long_link_copied_from_the_browser_works_too(): void
    {
        $this->saveOne(22, 'https://link.payway.com.kh/aba?id=NEWID1234567&amount=22.0&acc=003481801&code=1')->assertSessionHasNoErrors();

        $this->assertSame('NEWID1234567', PaymentSetting::sole()->links[22]['id']);
    }

    public function test_a_new_total_price_is_only_saved_with_its_link(): void
    {
        $table = $this->get('/dashboard/prices')->inertiaProps();
        $save = fn (int $price) => $this->put('/dashboard/prices', ['lengths' => $table['lengths'], 'removed' => [],
            'lessons' => array_replace_recursive($table['lessons'], [0 => ['prices' => [0 => $price]]])]);

        $save(22)->assertSessionHasErrors(['links' => 'Add the ABA link for $22 first.']);
        $this->assertSame(20, LessonType::firstWhere('slug', 'private')->prices[30]);
        $save(25)->assertSessionHasNoErrors(); // has a link for this amount already

        $this->abaSays(self::NEW_LINK);
        $this->saveOne(22, self::NEW_LINK)->assertSessionHasNoErrors();
        $save(22)->assertSessionHasNoErrors();
        $this->assertSame(22, LessonType::firstWhere('slug', 'private')->prices[30]);
    }

    public function test_links_with_another_amount_or_account_are_refused(): void
    {
        $refuse = function (string $message): void {
            $this->saveOne(22, self::NEW_LINK)->assertSessionHasErrors(['rows.0.link' => $message]);
            $this->assertSame(0, PaymentSetting::count());
            Http::swap(new Factory);
        };

        $this->abaSays(self::NEW_LINK, '20.5');
        $refuse('This link charges $20.5, not $22.');
        $this->abaSays(self::NEW_LINK, '20.0');
        $refuse('This link charges $20, not $22.');
        $this->abaSays(self::NEW_LINK, null);
        $refuse('This link has no amount. Make one for $22 in the ABA app.');
        $this->abaSays(self::NEW_LINK, account: '009999999');
        $refuse('This link pays account 009999999, not 003481801.');
        Http::fake([self::NEW_LINK => Http::response('', 301, ['Location' => 'https://www.ababank.com/km/aba-mobile/'])]);
        $refuse('ABA does not know this link. Copy it again from the ABA app.');
        Http::fake([self::NEW_LINK => Http::response('', 301, ['Location' => 'https://evil.example/aba?id=NEWID1234567&amount=22.0&acc=003481801'])]);
        $refuse('ABA does not know this link. Copy it again from the ABA app.');
        Http::fake([self::NEW_LINK => Http::failedConnection()]);
        $refuse('ABA could not be reached. Please try again.');
    }

    public function test_only_addresses_of_aba_are_looked_up(): void
    {
        foreach (['https://evil.example/pay.ababank.com/x', 'https://pay.ababank.com.evil.example/x', 'http://pay.ababank.com/x', 'https://pay.ababank.com@evil.example/x', 'javascript:alert(1)'] as $link) {
            $this->saveOne(20, $link)->assertSessionHasErrors('rows.0.link');
        }
        $this->saveOne(20, '', ['account' => 'abc'])->assertSessionHasErrors('account');
        $this->saveOne(20, '', ['name' => 'អាគ្វា'])->assertSessionHasErrors('name');
        Http::assertNothingSent();
        $this->assertSame(0, PaymentSetting::count());
    }

    public function test_another_account_needs_links_to_that_account(): void
    {
        $old = config('aquaholic.payment.links.20');
        $this->abaSays($old, '20.0');
        $this->saveOne(20, $old, ['account' => '001222333'])->assertSessionHasErrors(['rows.0.link' => 'This link pays account 003481801, not 001222333.']);

        $this->abaSays(self::NEW_LINK, '20.0', '001222333');
        $this->saveOne(20, self::NEW_LINK, ['account' => '001222333', 'name' => 'AQUAHOLIC CLUB'])->assertSessionHasNoErrors();

        $this->assertSame([20], array_keys(PaymentSetting::sole()->links)); // the others paid the old account
        $this->assertSame(['001222333', 'AQUAHOLIC CLUB', null], [$this->toPay(25)['account'], $this->toPay(25)['name'], $this->toPay(25)['qr']]);
    }

    public function test_a_new_price_gets_a_row_and_the_old_link_still_works(): void
    {
        $private = LessonType::firstWhere('slug', 'private');
        $private->update(['prices' => [30 => 22] + $private->prices]);

        $shown = $this->shown();

        $this->assertContains(22, array_column($shown['rows'], 'amount'));
        $this->assertNotContains(20, array_column($shown['rows'], 'amount'));
        $this->assertArrayNotHasKey(22, $shown['links']);
        $this->assertNotNull($this->toPay(20)['qr']); // booked before
    }
}
