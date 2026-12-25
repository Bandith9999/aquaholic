<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('ref')->unique();
            $table->foreignId('lesson_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('coach_id')->nullable()->constrained()->nullOnDelete(); // empty = any available coach
            $table->date('date');
            $table->time('start_time');
            $table->unsignedSmallInteger('length');
            $table->enum('status', ['pending', 'confirmed', 'cancelled'])->default('pending');
            $table->string('customer_name');
            $table->string('contact');
            $table->string('swimmer_age')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['coach_id', 'date', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
