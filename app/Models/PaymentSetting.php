<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Where parents pay: the club's bank account, and an ABA link with its QR picture for each total price.
 *
 * @property array<int, array{link: string|null, qr: string|null}> $links by amount in US$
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
            'links' => collect($first['links'])->map(fn (string $link, int $amount) => ['link' => $link, 'qr' => '/assets/pay/'.$amount.'.svg'])->all(),
        ]);
    }

    /** @return array{link: string|null, qr: string|null} */
    public function for(float $amount): array
    {
        return (fmod($amount, 1.0) === 0.0 ? $this->links[(int) $amount] ?? null : null) ?? ['link' => null, 'qr' => null];
    }

    /**
     * The table in the dashboard: a row for each total price, with the lessons that cost it.
     *
     * @return array{name: string, account: string, rows: list<array{amount: int, lessons: list<string>, link: string, qr: string|null}>}
     */
    public function toDashboardArray(): array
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

        return ['name' => $this->name, 'account' => $this->account, 'rows' => collect($lessons)->map(fn (array $names, int $amount) => [
            'amount' => $amount, 'lessons' => $names, 'link' => $this->for($amount)['link'] ?? '', 'qr' => $this->for($amount)['qr'],
        ])->values()->all()];
    }
}
