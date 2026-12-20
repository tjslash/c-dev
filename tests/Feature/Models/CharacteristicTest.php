<?php

use App\Models\Category;
use App\Models\CategoryCharacteristic;
use App\Models\Characteristic;
use App\Models\CharacteristicOption;
use App\Models\Measure;

it('resolves options associated with a characteristic', function (): void {
    $characteristic = Characteristic::query()->create([
        'title' => 'Color',
        'type' => 'list',
        'is_active' => true,
        'is_multiple' => false,
        'sort_order' => 0,
    ]);
    $option = CharacteristicOption::query()->create([
        'characteristic_id' => $characteristic->getKey(),
        'value' => 'Black',
        'sort_order' => 1,
    ]);

    expect($option->characteristic->is($characteristic))->toBeTrue();
    expect($characteristic->options->contains($option))->toBeTrue();
});

it('resolves the measure associated with a characteristic', function (): void {
    $measure = Measure::query()->create([
        'title' => 'Kilogram',
        'sign' => 'kg',
    ]);
    $characteristic = Characteristic::query()->create([
        'title' => 'Product weight',
        'type' => 'decimal',
        'measure_id' => $measure->getKey(),
        'is_active' => true,
        'is_multiple' => false,
        'sort_order' => 0,
    ]);

    expect($characteristic->measure->is($measure))->toBeTrue();
    expect($measure->characteristics->contains($characteristic))->toBeTrue();
});

it('associates characteristics with categories and exposes pivot attributes', function (): void {
    $category = Category::query()->forceCreate([
        'title' => 'Accessories',
        'slug' => 'accessories',
        'path' => 'accessories',
        'depth' => 0,
        'is_active' => true,
        'sort_order' => 0,
    ]);
    $characteristic = Characteristic::query()->create([
        'title' => 'Color',
        'type' => 'string',
        'is_active' => true,
        'is_multiple' => false,
        'sort_order' => 0,
    ]);

    $category->characteristics()->attach($characteristic, [
        'is_required' => true,
        'is_variant' => false,
        'is_filterable' => true,
        'is_short' => false,
        'sort_order' => 2,
    ]);

    $associatedCharacteristic = $category->characteristics()->firstOrFail();
    $associatedCategory = $characteristic->categories()->firstOrFail();

    expect($associatedCharacteristic->is($characteristic))->toBeTrue();
    expect($associatedCharacteristic->pivot)->toBeInstanceOf(CategoryCharacteristic::class);
    expect($associatedCharacteristic->pivot->is_required)->toBe(1);
    expect($associatedCharacteristic->pivot->sort_order)->toBe(2);
    expect($associatedCategory->is($category))->toBeTrue();
    expect($associatedCategory->pivot)->toBeInstanceOf(CategoryCharacteristic::class);
});

it('creates category characteristics through the has-many relationship', function (): void {
    $category = Category::query()->forceCreate([
        'title' => 'Accessories',
        'slug' => 'accessories',
        'path' => 'accessories',
        'depth' => 0,
        'is_active' => true,
        'sort_order' => 0,
    ]);
    $characteristic = Characteristic::query()->create([
        'title' => 'Color',
        'type' => 'string',
        'is_active' => true,
        'is_multiple' => false,
        'sort_order' => 0,
    ]);

    $categoryCharacteristic = $category->categoryCharacteristics()->create([
        'characteristic_id' => $characteristic->getKey(),
        'is_required' => true,
        'sort_order' => 2,
    ]);

    expect($categoryCharacteristic)->toBeInstanceOf(CategoryCharacteristic::class);
    expect($categoryCharacteristic->category->is($category))->toBeTrue();
    expect($categoryCharacteristic->characteristic->is($characteristic))->toBeTrue();

    $this->assertDatabaseHas('category_characteristics', [
        'id' => $categoryCharacteristic->getKey(),
        'category_id' => $category->getKey(),
        'characteristic_id' => $characteristic->getKey(),
        'is_required' => true,
        'sort_order' => 2,
    ]);
});
