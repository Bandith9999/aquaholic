<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What each coach earns and what they were paid. A coach's balance is the pay of their done lessons minus their payments.
     */
    public function up(): void
    {
        Schema::create('coach_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->json('amounts'); // US$ by session length: {"30": 6, "45": 8, "60": 10}
            $table->timestamps();
            $table->unique(['coach_id', 'starts_on']);
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('coach_pay', 8, 2)->nullable(); // fixed when the lesson is marked as done
        });
        Schema::create('coach_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->date('paid_on');
            $table->string('reference', 190)->nullable();
            $table->string('receipt')->nullable(); // file name, kept out of public/uploads
            $table->foreignId('paid_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable(); // a mistake: kept in the list, not counted
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coach_payments');
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('coach_pay');
        });
        Schema::dropIfExists('coach_rates');
    }
};
