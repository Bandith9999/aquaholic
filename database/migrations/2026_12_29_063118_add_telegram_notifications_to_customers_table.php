<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The chat with the club's bot is where messages go. It is not the same as the Telegram login (provider_id). */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->bigInteger('telegram_chat_id')->nullable()->unique();
            $table->timestamp('telegram_connected_at')->nullable();
            $table->json('telegram_off')->nullable(); // the kinds of messages they don't want (ParentTelegram::KINDS)
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['telegram_chat_id']);
            $table->dropColumn(['telegram_chat_id', 'telegram_connected_at', 'telegram_off']);
        });
    }
};
