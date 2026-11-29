<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Creates one demo login for local use. No business data is seeded, so nothing
     * fabricated can ever appear as a business fact.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('Demo account skipped: only created when APP_ENV=local.');

            return;
        }
        if (User::where('email', 'demo@example.com')->exists()) {
            $this->command?->info('Demo account already exists (password unchanged).');

            return;
        }
        $password = config('sitebuilder.demo_password') ?: Str::password(14, symbols: false);
        User::create(['name' => 'Demo Owner', 'email' => 'demo@example.com', 'password' => $password]);
        $this->command?->info("Demo login: demo@example.com / $password");
    }
}
