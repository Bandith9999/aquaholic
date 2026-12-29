<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A lesson that is booked every week until it is stopped; then its row is deleted and the lessons that stay are ordinary ones. */
    public function up(): void
    {
        Schema::create('weekly_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_id')->constrained()->cascadeOnDelete();
            $table->time('start_time');
            $table->date('next_date'); // the first week that is not booked yet
            $table->timestamps();
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('weekly_booking_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('weekly_booking_id');
        });
        Schema::dropIfExists('weekly_bookings');
    }
};
