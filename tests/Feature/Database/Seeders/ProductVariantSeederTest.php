<?php

use App\Enums\ProductVariantStatus;
use App\Models\ProductVariant;
use Database\Seeders\ProductVariantSeeder;
use Illuminate\Support\Facades\DB;

it('creates source variants with the requested title and a fallback currency', function (): void {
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
        'id' => 14125,
        'category_id' => 1,
        'title' => 'Test product',
        'slug' => 'test-product',
        'in_stock' => true,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('currencies')->insert([
        'id' => 1,
        'name' => 'Рубль',
        'sign' => 'RUB',
        'code' => '₽',
        'visible' => true,
    ]);

    $this->seed(ProductVariantSeeder::class);

    $variant = ProductVariant::query()->findOrFail(3);

    expect($variant->title)->toBe('Комплектация №3')
        ->and($variant->price)->toBe('66700.00')
        ->and($variant->currency_id)->toBe(1)
        ->and($variant->status)->toBe(ProductVariantStatus::InStock);
});
