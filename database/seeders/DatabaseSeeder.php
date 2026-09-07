<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seeders run in the order listed, so a table must be seeded before
     * anything that references it.
     */
    public function run(): void
    {
        // Reference data. Part of the application, not test fixtures — these
        // rows belong in every environment including production.
        $this->call([
            CategorySeeder::class,
        ]);

        // Invented people and transactions. Useful for building screens
        // against, and must never reach a live database.
        if (app()->environment('local', 'testing')) {
            $this->call([
                DevelopmentSeeder::class,
            ]);
        }
    }
}
