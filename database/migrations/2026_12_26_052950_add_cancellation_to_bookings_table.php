<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who cancelled a booking and why, and which account last confirmed, cancelled or reopened it.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('cancelled_by', 20)->nullable()->after('status'); // swimmer, coach or club
            $table->string('cancel_reason', 300)->nullable()->after('cancelled_by');
            $table->foreignId('handled_by_id')->nullable()->after('cancel_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable()->after('handled_by_id');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('handled_by_id');
            $table->dropColumn(['cancelled_by', 'cancel_reason', 'handled_at']);
        });
    }
};
