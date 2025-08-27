<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Varsayılan seeder'larınızdan sonra:
        $this->call([
            MessageDeliverySeeder::class,
        ]);
    }
}
