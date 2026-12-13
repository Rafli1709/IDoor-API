<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with the sample data.
     *
     * Lets `php artisan db:seed` and `php artisan migrate --seed` work
     * without naming a class. The data itself is in DataSeeder.
     */
    public function run(): void
    {
        $this->call(DataSeeder::class);
    }
}
