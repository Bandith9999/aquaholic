<?php

use App\Models\Customer;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /** Bookings from before parents had accounts go to the account with the same phone number. */
    public function up(): void
    {
        Customer::whereNotNull('phone')->each(fn (Customer $customer) => $customer->connectBookings());
    }

    public function down(): void {}
};
