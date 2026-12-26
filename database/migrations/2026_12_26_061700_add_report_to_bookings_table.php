<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lessons can be marked as done, with an optional report: a note and photos.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->enum('status', ['pending', 'confirmed', 'done', 'cancelled'])->default('pending')->change();
            $table->text('report_note')->nullable()->after('notes');
            $table->json('report_photos')->nullable()->after('report_note'); // file names in storage/app/private/booking-reports/<id>
        });
    }

    public function down(): void
    {
        DB::table('bookings')->where('status', 'done')->update(['status' => 'confirmed']);
        Schema::table('bookings', function (Blueprint $table) {
            $table->enum('status', ['pending', 'confirmed', 'cancelled'])->default('pending')->change();
            $table->dropColumn(['report_note', 'report_photos']);
        });
    }
};
