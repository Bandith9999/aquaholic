<?php

namespace Tests\Unit;

use App\Support\Khqr;
use App\Support\QrCode;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class KhqrTest extends TestCase
{
    /** Texts from the QR codes on ABA's own pages. */
    #[TestWith(['00020101021229450016abaakhppxxx@abaa01090034818010208ABA Bank40390006abaP2P011250A49C7A29520209003481801520400005303840540520.005802KH5910OWN MANITH6010Phnom Penh9934001317985309434300113183006694343063048DCF', 20, 1798530943430])]
    #[TestWith(['00020101021229450016abaakhppxxx@abaa01090034818010208ABA Bank40390006abaP2P011250A49C7A29520209003481801520400005303840540570.005802KH5910OWN MANITH6010Phnom Penh9934001317985309483820113183006694838263042394', 70, 1798530948382])]
    public function test_the_text_is_the_same_as_from_the_bank(string $bank, int $amount, int $madeAt): void
    {
        $this->assertSame($bank, Khqr::text('50A49C7A2952', '003481801', 'OWN MANITH', $amount, Carbon::createFromTimestampMs($madeAt)));
    }

    public function test_the_picture_is_a_square_qr_that_grows_with_the_text(): void
    {
        $this->assertCount(21, QrCode::modules('Aquaholic'));
        $modules = QrCode::modules(str_repeat('a', 208));
        $this->assertCount(53, $modules);
        $this->assertSame(array_fill(0, 53, 53), array_map(count(...), $modules));
        $this->assertSame([true, true, true, true, true, true, true, false], array_slice($modules[0], 0, 8)); // the corner square
        $this->assertStringStartsWith('data:image/svg+xml;base64,', QrCode::dataUri('Aquaholic'));
    }
}
