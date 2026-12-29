<?php

use App\Models\SitePage;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /** The second button at the top of the home page, unless an admin has already changed it. */
    public function up(): void
    {
        $home = SitePage::firstWhere('key', 'home');
        $content = $home?->content;
        if (($content['hero']['second_button']['en'] ?? null) === 'Explore lessons') {
            $content['hero']['second_button'] = ['en' => 'Explore programmes', 'km' => 'ស្វែងយល់ពីកម្មវិធី'];
            $home->update(['content' => $content]);
        }
    }
};
