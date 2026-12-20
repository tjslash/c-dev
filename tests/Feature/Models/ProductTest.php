<?php

use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Product;

it('generates a slug and resolves its category and manufacturer', function (): void {
    $category = Category::query()->create([
        'title' => 'Office furniture',
        'path' => '',
        'depth' => 0,
    ]);
    $manufacturer = Manufacturer::query()->create([
        'title' => 'Northwind Equipment',
    ]);

    $product = Product::query()->create([
        'title' => 'Ergonomic desk',
        'category_id' => $category->getKey(),
        'manufacturer_id' => $manufacturer->getKey(),
    ]);

    expect($product->slug)->toBe('ergonomic-desk')
        ->and($product->category->is($category))->toBeTrue()
        ->and($product->manufacturer->is($manufacturer))->toBeTrue();
});

it('allows a product without a manufacturer', function (): void {
    $category = Category::query()->create([
        'title' => 'Storage furniture',
        'path' => '',
        'depth' => 0,
    ]);

    $product = Product::query()->create([
        'title' => 'Storage cabinet',
        'category_id' => $category->getKey(),
    ]);

    expect($product->manufacturer)->toBeNull();
});
