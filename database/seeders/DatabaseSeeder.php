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
        $this->call([
            UserSeeder::class,
            PermissionSeeder::class,
            MeasureSeeder::class,
            CurrencySeeder::class,
            CategorySeeder::class,
            ManufacturerSeeder::class,
            CharacteristicSeeder::class,
            CategoryCharacteristicSeeder::class,
            ProductSeeder::class,
            ProductVariantSeeder::class,
            ProductCharacteristicValueSeeder::class,
            ProductImageSeeder::class,
            ProductDocumentSeeder::class,
        ]);
    }
}
