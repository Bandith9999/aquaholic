<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An admin answers a question and can show both on the Contact page, under Community questions.
     */
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->text('question')->nullable()->after('message'); // the message as shown on the website, checked by an admin
            $table->text('answer')->nullable()->after('question');
            $table->timestamp('published_at')->nullable()->index()->after('answer');
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropIndex(['published_at']);
            $table->dropColumn(['question', 'answer', 'published_at']);
        });
    }
};
