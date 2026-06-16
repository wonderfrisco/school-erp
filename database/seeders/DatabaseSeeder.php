<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Run order is important — Spatie permissions must come before sample data.
     */
    public function run(): void
    {
        $this->command->info('🌱 Starting database seeding...');

        $this->call([
            // 1. Core Spatie roles and permissions (must be first)
            RolesPermissionsSeeder::class,

            // 2. Ghana location data
            GhanaRegionsDistrictsSeeder::class,

            // 3. Demo school with classes, staff, houses and 30 students
            SampleDataSeeder::class,
        ]);

        $this->command->info('✅ Database seeding complete.');
    }
}
