<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\LessonType;
use App\Models\PaymentSetting;
use App\Models\User;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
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
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    protected function tearDown(): void
    {
        foreach (PaymentSetting::first()?->links ?? [] as $row) {
            if (str_starts_with((string) $row['qr'], '/uploads/pay/')) {
                File::delete(public_path($row['qr']));
            }
        }
        parent::tearDown();
    }

    /** @return array<string, mixed> */
    private function shown(): array
    {
        return $this->get('/dashboard/prices')->inertiaProps('payment');
    }

    /** @param  array<int, array<string, mixed>>  $changes by amount */
    private function save(array $changes = [], array $account = []): TestResponse
    {
        $shown = $this->shown();

        return $this->post('/dashboard/prices/payment', ['name' => $shown['name'], 'account' => $shown['account'], ...$account,
            'rows' => array_map(fn (array $row) => ['amount' => $row['amount'], 'link' => $row['link'], ...$changes[$row['amount']] ?? []], $shown['rows'])]);
    }

    /** @return array<string, mixed> */
    private function toPay(int $amount): array
    {
        return (new Booking)->forceFill(['ref' => 'A', 'status' => 'unpaid', 'price' => $amount, 'date' => '2030-01-15', 'start_time' => '16:00', 'length' => 30])->toPay();
    }

    public function test_the_table_has_a_row_for_each_total_price(): void
    {
        $shown = $this->shown();

        $this->assertSame([20, 25, 30, 36, 40, 45, 50, 60, 70], array_column($shown['rows'], 'amount'));
        $this->assertSame(['Private 60 min', 'Sibling 30 min'], $shown['rows'][2]['lessons']);
        $this->assertSame([config('aquaholic.payment.links.30'), '/assets/pay/30.svg'], [$shown['rows'][2]['link'], $shown['rows'][2]['qr']]);

        $this->save()->assertSessionHasNoErrors();
        $this->assertEquals($shown, $this->shown());
    }

    public function test_parents_pay_with_the_new_link_and_never_with_the_old_qr(): void
    {
        $this->save([30 => ['link' => self::NEW_LINK], 20 => ['link' => '']], ['name' => 'AQUAHOLIC CLUB', 'account' => '001 222 333'])->assertSessionHasNoErrors();

        $pay = $this->toPay(30);
        $this->assertSame([self::NEW_LINK, null, 'AQUAHOLIC CLUB', '001222333'], [$pay['link'], $pay['qr'], $pay['name'], $pay['account']]);
        $this->assertSame([null, null], [$this->toPay(20)['link'], $this->toPay(20)['qr']]);
        $this->assertSame('/assets/pay/25.svg', $this->toPay(25)['qr']);
    }

    public function test_a_qr_picture_is_saved_replaced_and_removed(): void
    {
        $qr = fn () => UploadedFile::fake()->image('qr.png', 300, 300);
        $this->save([30 => ['link' => self::NEW_LINK, 'file' => $qr()]])->assertSessionHasNoErrors();
        $first = $this->toPay(30)['qr'];
        $this->assertFileExists(public_path($first));

        $this->save([30 => ['file' => $qr()]])->assertSessionHasNoErrors();
        $second = $this->toPay(30)['qr'];
        $this->assertFileDoesNotExist(public_path($first));
        $this->assertFileExists(public_path($second));

        $this->save([30 => ['remove_qr' => true]])->assertSessionHasNoErrors();
        $this->assertSame([self::NEW_LINK, null], [$this->toPay(30)['link'], $this->toPay(30)['qr']]);
        $this->assertFileDoesNotExist(public_path($second));
    }

    public function test_a_new_price_gets_a_row_and_the_old_link_still_works(): void
    {
        $this->save()->assertSessionHasNoErrors();
        $private = LessonType::firstWhere('slug', 'private');
        $private->update(['prices' => [...$private->prices, 30 => 22] + $private->prices]);

        $rows = collect($this->shown()['rows'])->keyBy('amount');
        $this->assertSame(['', null], [$rows[22]['link'], $rows[22]['qr']]);
        $this->assertFalse($rows->has(20));
        $this->save([22 => ['link' => self::NEW_LINK]])->assertSessionHasNoErrors();
        $this->assertSame(self::NEW_LINK, $this->toPay(22)['link']);
        $this->assertSame(config('aquaholic.payment.links.20'), $this->toPay(20)['link']); // booked before
    }

    public function test_wrong_links_and_accounts_are_refused(): void
    {
        foreach (['https://evil.example/ababank.com/x', 'https://ababank.com.evil.example/x', 'http://pay.ababank.com/x', 'javascript:alert(1)'] as $link) {
            $this->save([20 => ['link' => $link]])->assertSessionHasErrors('rows.0.link');
        }
        $this->save([20 => ['link' => self::NEW_LINK], 25 => ['link' => self::NEW_LINK]])->assertSessionHasErrors('rows.0.link');
        $this->save([20 => ['file' => UploadedFile::fake()->create('qr.svg', 5, 'image/svg+xml')]])->assertSessionHasErrors('rows.0.file');
        $this->save(account: ['account' => 'abc'])->assertSessionHasErrors('account');
        $this->assertSame(0, PaymentSetting::count());
    }
}
