<?php

namespace App\Models;

use App\Support\ParentTelegram;
use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/** News from an admin to every parent who connected the Telegram bot. */
#[Fillable(['user_id', 'message', 'sent_count', 'last_customer_id', 'finished_at'])]
class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory;

    private const BATCH = 50;

    protected function casts(): array
    {
        return ['finished_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** How many parents get an announcement sent now. */
    public static function audience(): int
    {
        return Customer::whereNotNull('telegram_chat_id')->get()->filter(fn (Customer $customer) => $customer->getsTelegram())->count();
    }

    /**
     * Sends it to one parent after another. When the time is up it stops, and the next call goes on from there;
     * nobody gets it twice.
     */
    public function deliver(int $seconds): void
    {
        $lock = Cache::lock('announcement:'.$this->id, $seconds + 60);
        if (! $lock->get()) {
            return; // being sent right now
        }

        try {
            $this->refresh();
            $end = now()->addSeconds($seconds);
            while (($parents = $this->nextParents())->isNotEmpty()) {
                foreach ($parents as $customer) {
                    if (now()->gte($end)) {
                        return;
                    }
                    $this->update(['last_customer_id' => $customer->id]);
                    if ($customer->getsTelegram() && ParentTelegram::send($customer, '<b>Aquaholic Swim Club</b>'."\n\n".e($this->message))) {
                        $this->increment('sent_count');
                    }
                }
            }
            $this->update(['finished_at' => $this->finished_at ?? now()]);
        } finally {
            $lock->release();
        }
    }

    /** @return Collection<int, Customer> */
    private function nextParents(): Collection
    {
        return Customer::whereNotNull('telegram_chat_id')->where('telegram_connected_at', '<=', $this->created_at)
            ->where('id', '>', $this->last_customer_id)->orderBy('id')->limit(self::BATCH)->get();
    }
}
