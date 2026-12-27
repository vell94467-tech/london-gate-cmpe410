<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isLocal() && config('database.default') === 'sqlite' && config('seeding.admin_password')) {
            $this->call(LocalDemoSeeder::class);
        }
    }
}
