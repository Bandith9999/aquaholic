<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(SiteSeeder::class);

        // First admin account: set ADMIN_EMAIL / ADMIN_PASSWORD in .env, or a password is generated and shown once.
        $email = env('ADMIN_EMAIL', 'admin@aquaholic.local');
        if (User::where('email', $email)->doesntExist()) {
            $password = env('ADMIN_PASSWORD') ?: Str::password(14, symbols: false);
            User::create(['name' => 'Aquaholic Admin', 'username' => 'admin', 'email' => $email, 'password' => $password, 'role' => 'admin']);
            $this->command?->warn("Admin account: {$email} / {$password}  (change the password after signing in)");
        }
    }
}
