<?php

namespace App\Console\Commands;

use App\Models\Announcement;
use App\Support\ParentTelegram;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('announcements:send')]
#[Description('Finish announcements that were not sent to every parent yet (every hour, routes/console.php)')]
class SendAnnouncements extends Command
{
    public function handle(): int
    {
        if (ParentTelegram::isReady()) {
            Announcement::whereNull('finished_at')->oldest('id')->get()->each->deliver(600);
        }

        return self::SUCCESS;
    }
}
