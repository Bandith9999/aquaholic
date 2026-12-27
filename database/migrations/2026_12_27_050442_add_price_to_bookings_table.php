<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What the swimmer pays, fixed when the lesson is done so new prices never change past earnings.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('price', 8, 2)->nullable();
        });

        // lessons that are already done get today's price
        foreach (DB::table('lesson_types')->get(['id', 'prices']) as $type) {
            foreach (json_decode($type->prices, true) ?? [] as $minutes => $price) {
                DB::table('bookings')->where('status', 'done')->where('lesson_type_id', $type->id)->where('length', $minutes)->update(['price' => $price]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('price');
        });
    }
};
