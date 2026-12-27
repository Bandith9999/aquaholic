<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An account an admin adds by phone number has no Google or Telegram until the parent signs up with that number.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('provider', 20)->nullable()->change(); // google or telegram
            $table->string('provider_id', 100)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('provider', 20)->nullable(false)->change();
            $table->string('provider_id', 100)->nullable(false)->change();
        });
    }
};
