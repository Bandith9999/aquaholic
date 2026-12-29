<?php

namespace App\Models;

use App\Support\Khqr;
use App\Support\QrCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Where parents pay: the club's bank account, and an ABA link for each total price. The QR is made from the link.
 *
 * @property array<int, array{link: string, id: string}> $links by amount in US$; "id" is the ABA ID in the link
 */
#[Fillable(['name', 'account', 'links'])]
class PaymentSetting extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['links' => 'array'];
    }

    /** What an admin saved, or the club's first links from the config file. */
    public static function current(): self
    {
        $first = config('aquaholic.payment');

        return self::first() ?? new self([
            'name' => $first['name'], 'account' => $first['account'],
            'links' => array_map(fn (string $link) => ['link' => $link, 'id' => $first['aba_id']], $first['links']),
        ]);
    }

    /** @return array{link: string|null, qr: string|null} */
    public function for(float $amount): array
    {
        $saved = fmod($amount, 1.0) === 0.0 ? $this->links[(int) $amount] ?? null : null;

        if (! $saved) {
            return ['link' => null, 'qr' => null];
        }
        $text = Khqr::text($saved['id'], $this->account, $this->name, $amount); // another one each day, so it never gets too old

        return ['link' => $saved['link'], 'qr' => Cache::remember('khqr:'.hash('sha256', $text), now()->addDay(), fn () => QrCode::dataUri($text))];
    }

    /**
     * The table in the dashboard: a row for each total price, with the lessons that cost it. "links" also has the amounts
     * that no saved price uses, for a price that is being typed.
     *
     * @return array{name: string, account: string, rows: list<array{amount: int, lessons: list<string>}>, links: object}
     */
    public function toDashboardArray(): array
    {
        return ['name' => $this->name, 'account' => $this->account,
            'rows' => collect(self::lessonsByTotal())->map(fn (array $lessons, int $amount) => ['amount' => $amount, 'lessons' => $lessons])->values()->all(),
            'links' => (object) collect($this->links)->map(fn (array $saved, int $amount) => $this->for($amount))->all()];
    }

    /** @return array<int, list<string>> the lessons that cost each total price */
    public static function lessonsByTotal(): array
    {
        $lessons = [];
        foreach (LessonType::orderBy('sort_order')->orderBy('id')->get() as $lesson) {
            foreach (SessionLength::minutes() as $minutes) {
                if ($total = (int) $lesson->totalFor($minutes)) {
                    $lessons[$total][] = $lesson->name.' '.$minutes.' min';
                }
            }
        }
        ksort($lessons);

        return $lessons;
    }
}
