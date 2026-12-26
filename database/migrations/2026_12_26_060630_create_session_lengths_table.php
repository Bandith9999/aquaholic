<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Session lengths and package discounts move from config/aquaholic.php to the database, and lesson
     * types get a Khmer name. Removed lesson types are kept (soft deleted) for the bookings that use them.
     */
    public function up(): void
    {
        Schema::create('session_lengths', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('minutes')->unique();
            $table->unsignedInteger('package_discount')->default(0); // US$ off 10 single sessions
            $table->timestamps();
        });
        foreach ([30 => 10, 45 => 15, 60 => 20] as $minutes => $discount) {
            DB::table('session_lengths')->insert(['minutes' => $minutes, 'package_discount' => $discount, 'created_at' => now(), 'updated_at' => now()]);
        }

        Schema::table('lesson_types', function (Blueprint $table) {
            $table->string('name_km')->nullable()->after('name');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('lesson_types', function (Blueprint $table) {
            $table->dropColumn('name_km');
            $table->dropSoftDeletes();
        });
        Schema::dropIfExists('session_lengths');
    }
};
