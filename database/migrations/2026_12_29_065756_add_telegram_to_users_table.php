<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Staff connect the club's bot to get their dashboard notifications there, like parents (customers table). */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->bigInteger('telegram_chat_id')->nullable()->unique();
            $table->string('telegram_username', 64)->nullable();
            $table->timestamp('telegram_connected_at')->nullable();
            $table->boolean('telegram_stopped')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['telegram_chat_id']);
            $table->dropColumn(['telegram_chat_id', 'telegram_username', 'telegram_connected_at', 'telegram_stopped']);
        });
    }
};
