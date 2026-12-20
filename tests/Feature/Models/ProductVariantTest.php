<?php

use App\Models\Category;
use App\Models\Currency;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

function createVariantProduct(): Product
{
    $category = Category::query()->create([
        'title' => 'Equipment',
        'path' => '',
        'depth' => 0,
    ]);

    return Product::query()->create([
        'title' => 'Machine',
        'category_id' => $category->getKey(),
    ]);
}

it('resolves a variant currency and its inverse relationship', function (): void {
    $product = createVariantProduct();
    $currency = Currency::query()->create(['name' => 'Ruble', 'sign' => 'RUB', 'code' => '₽']);

    $variant = $product->variants()->create([
        'title' => 'Standard',
        'slug' => 'standard',
        'status' => 'in_stock',
        'currency_id' => $currency->getKey(),
    ]);

    expect($variant->fresh()->currency->is($currency))->toBeTrue();
    expect($currency->productVariants->contains($variant))->toBeTrue();
    $this->assertDatabaseHas('product_variants', [
        'id' => $variant->getKey(),
        'currency_id' => $currency->getKey(),
    ]);
});

it('rejects variants without a valid currency', function (array $currency): void {
    $product = createVariantProduct();

    expect(fn () => $product->variants()->create(array_merge([
        'title' => 'Standard',
        'slug' => 'standard',
        'status' => 'in_stock',
    ], $currency)))->toThrow(QueryException::class);
})->with([
    'omitted currency' => [[]],
    'null currency' => [['currency_id' => null]],
    'unknown currency' => [['currency_id' => 999999]],
]);

it('prevents deletion of a currency used by a variant', function (): void {
    $product = createVariantProduct();
    $currency = Currency::query()->create(['name' => 'Ruble', 'sign' => 'RUB', 'code' => '₽']);
    $product->variants()->create([
        'title' => 'Standard',
        'slug' => 'standard',
        'status' => 'in_stock',
        'currency_id' => $currency->getKey(),
    ]);

    expect(fn () => $currency->delete())->toThrow(QueryException::class);
    $this->assertModelExists($currency);
});

it('replaces currency and restores the original column on an empty table', function (): void {
    $migration = require database_path('migrations/2026_11_24_063952_replace_currency_with_currency_id_on_product_variants_table.php');

    $migration->down();

    expect(Schema::hasColumn('product_variants', 'currency'))->toBeTrue();
    expect(Schema::hasColumn('product_variants', 'currency_id'))->toBeFalse();

    $migration->up();

    expect(Schema::hasColumn('product_variants', 'currency_id'))->toBeTrue();
    expect(Schema::hasColumn('product_variants', 'currency'))->toBeFalse();
});
