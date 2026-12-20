<?php

use Database\Seeders\ProductImageSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

it('stores imported product images on the public disk at Filament-readable paths', function (): void {
    config(['seeders.images.base_url' => 'https://seed-files.test']);
    Storage::fake('public');
    Http::preventStrayRequests();
    Http::fake([
        'https://seed-files.test/upload/products/*' => Http::response('image-data', 200),
    ]);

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
        'id' => 10,
        'category_id' => 1,
        'title' => 'Test product',
        'slug' => 'test-product',
        'in_stock' => true,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->seed(ProductImageSeeder::class);

    $this->assertDatabaseHas('product_images', [
        'id' => 50,
        'product_id' => 10,
        'file_path' => 'products/10/images/50/category_products_list_5.jpg',
        'alt' => 'Test product',
    ]);
    Storage::disk('public')->assertExists('products/10/images/50/category_products_list_5.jpg');
    Http::assertSent(fn ($request): bool => $request->url() === 'https://seed-files.test/upload/products/1/category_products_list_5.jpg');
});
