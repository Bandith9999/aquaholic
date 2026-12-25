<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extra photos for a news post, shown in the story pop-up: [{image, caption}].
     */
    public function up(): void
    {
        Schema::table('news_posts', function (Blueprint $table) {
            $table->json('gallery')->nullable()->after('alt');
        });
    }

    public function down(): void
    {
        Schema::table('news_posts', function (Blueprint $table) {
            $table->dropColumn('gallery');
        });
    }
};
