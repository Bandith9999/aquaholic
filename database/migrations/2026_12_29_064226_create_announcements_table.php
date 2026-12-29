<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('message');
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedBigInteger('last_customer_id')->default(0); // how far sending got, to go on from there
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        // no more choosing between kinds of messages: parents get all, or none after /stop in the bot
        Schema::table('customers', fn (Blueprint $table) => $table->boolean('telegram_stopped')->default(false));
        DB::table('customers')->whereNotNull('telegram_off')->get(['id', 'telegram_off'])
            ->filter(fn (object $customer) => count(json_decode($customer->telegram_off, true) ?? []) === 3)
            ->each(fn (object $customer) => DB::table('customers')->where('id', $customer->id)->update(['telegram_stopped' => true]));
        Schema::table('customers', fn (Blueprint $table) => $table->dropColumn('telegram_off'));
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('telegram_stopped');
            $table->json('telegram_off')->nullable();
        });
        Schema::dropIfExists('announcements');
    }
};
