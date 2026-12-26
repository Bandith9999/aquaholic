<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Age instead of birth year, and progress (the level they started at and the level now) instead of one level.
     */
    public function up(): void
    {
        Schema::table('swimmers', function (Blueprint $table) {
            $table->unsignedTinyInteger('age')->nullable()->after('name');
            $table->string('start_level', 60)->nullable()->after('age');
            $table->string('current_level', 60)->nullable()->after('start_level');
        });
        DB::table('swimmers')->whereNotNull('level')->update(['start_level' => DB::raw('level'), 'current_level' => DB::raw('level')]);
        DB::table('swimmers')->whereNotNull('birth_year')->update(['age' => DB::raw(now()->year.' - birth_year')]);
        Schema::table('swimmers', function (Blueprint $table) {
            $table->dropColumn(['birth_year', 'level']);
        });
    }

    public function down(): void
    {
        Schema::table('swimmers', function (Blueprint $table) {
            $table->unsignedSmallInteger('birth_year')->nullable()->after('name');
            $table->string('level', 60)->nullable()->after('birth_year');
        });
        DB::table('swimmers')->update(['level' => DB::raw('current_level')]);
        DB::table('swimmers')->whereNotNull('age')->update(['birth_year' => DB::raw(now()->year.' - age')]);
        Schema::table('swimmers', function (Blueprint $table) {
            $table->dropColumn(['age', 'start_level', 'current_level']);
        });
    }
};
