<?php

use App\Support\CambodianPhone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Swimmers booked by hand are kept too, with a phone number, until they are added to a parent account.
     */
    public function up(): void
    {
        Schema::table('swimmers', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_id')->nullable()->change();
            $table->string('contact', 120)->nullable()->after('name');
        });

        // the ones who were booked by hand before: the same name and phone number is one swimmer
        DB::table('bookings')->whereNull('customer_id')->whereNull('swimmer_id')->orderBy('id')->get(['id', 'customer_name', 'swimmer_name', 'contact', 'swimmer_age'])
            ->groupBy(function (object $lesson) {
                $words = preg_split('/\s+/u', mb_strtolower(trim($lesson->swimmer_name ?? $lesson->customer_name)));
                sort($words);

                return implode(' ', $words).'|'.(CambodianPhone::normalize($lesson->contact) ?? mb_strtolower(trim($lesson->contact)));
            })
            ->each(function ($lessons) {
                $last = $lessons->last();
                $age = $lessons->pluck('swimmer_age')->map(fn (?string $age) => trim((string) $age))->last(fn (string $age) => ctype_digit($age) && (int) $age <= 110);
                $id = DB::table('swimmers')->insertGetId(['name' => mb_substr(trim($last->swimmer_name ?? $last->customer_name), 0, 120), 'contact' => mb_substr($last->contact, 0, 120),
                    'age' => $age === null ? null : (int) $age, 'is_owner' => false, 'created_at' => now(), 'updated_at' => now()]);
                foreach ($lessons->pluck('id')->chunk(500) as $ids) {
                    DB::table('bookings')->whereIn('id', $ids)->update(['swimmer_id' => $id]);
                }
            });
    }

    public function down(): void
    {
        DB::table('bookings')->whereIn('swimmer_id', DB::table('swimmers')->whereNull('customer_id')->select('id'))->update(['swimmer_id' => null]);
        DB::table('swimmers')->whereNull('customer_id')->delete();
        Schema::table('swimmers', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_id')->nullable(false)->change();
            $table->dropColumn('contact');
        });
    }
};
