<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Parents pay when they book. An unpaid lesson does not take the coach's time.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->enum('status', ['unpaid', 'pending', 'confirmed', 'done', 'cancelled'])->default('pending')->change();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete(); // stays when the lesson is deleted, so its receipt can't be used again
            $table->decimal('amount', 8, 2);
            $table->string('status', 20)->default('review')->index(); // review, approved or rejected
            $table->string('receipt')->nullable(); // on the private disk; empty when an admin marked it as paid
            $table->char('receipt_hash', 64)->nullable()->index();
            $table->json('reading')->nullable(); // what the AI read on the receipt
            $table->string('transaction_number', 100)->nullable();
            $table->string('reason', 300)->nullable(); // why it was rejected or has to be checked
            $table->foreignId('reviewed_by_id')->nullable()->constrained('users')->nullOnDelete(); // empty: the AI
            $table->timestamps();
        });

        // every number on a used receipt, so one bank transaction pays for one lesson
        Schema::create('payment_numbers', function (Blueprint $table) {
            $table->string('number', 100)->primary();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_numbers');
        Schema::dropIfExists('payments');
        DB::table('bookings')->where('status', 'unpaid')->update(['status' => 'cancelled']);
        Schema::table('bookings', function (Blueprint $table) {
            $table->enum('status', ['pending', 'confirmed', 'done', 'cancelled'])->default('pending')->change();
        });
    }
};
