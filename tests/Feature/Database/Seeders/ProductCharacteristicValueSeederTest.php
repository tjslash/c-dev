<?php

use Database\Seeders\ProductCharacteristicValueSeeder;
use Illuminate\Support\Facades\DB;

it('preserves legacy ids and string values when importing product characteristics', function (): void {
    DB::table('categories')->insert([
        'id' => 1,
        'title' => 'Test category',
        'slug' => 'test-category',
        'path' => '1/',
        'depth' => 0,
        'is_active' => true,
        'sort_order' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('products')->insert([
        'id' => 2450,
        'category_id' => 1,
        'title' => 'Test product',
        'slug' => 'test-product',
        'in_stock' => true,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('characteristics')->insert([
        'id' => 5684,
        'title' => 'Трансмиссия',
        'slug' => 'transmissiya',
        'type' => 'string',
        'is_multiple' => false,
        'is_active' => true,
        'sort_order' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->seed(ProductCharacteristicValueSeeder::class);

    $this->assertDatabaseHas('product_characteristic_values', [
        'id' => 80295,
        'product_id' => 2450,
        'characteristic_id' => 5684,
        'value_string' => 'механическая, 3 вперёд / 3 назад',
    ]);
});
