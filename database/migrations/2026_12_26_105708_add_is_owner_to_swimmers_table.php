<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A swimmer is the account owner or, when this is off, their child.
     */
    public function up(): void
    {
        Schema::table('swimmers', function (Blueprint $table) {
            $table->boolean('is_owner')->default(false)->after('customer_id');
        });
    }

    public function down(): void
    {
        Schema::table('swimmers', function (Blueprint $table) {
            $table->dropColumn('is_owner');
        });
    }
};
