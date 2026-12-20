<?php

use App\Enums\ProductVariantStatus;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Models\Category;
use App\Models\Characteristic;
use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductCharacteristicValue;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
    Role::findOrCreate('Super Admin', 'web');
    $user = User::factory()->create();
    $user->assignRole('Super Admin');
    $this->actingAs($user);
});

it('creates and displays each variant status', function (string $value, ProductVariantStatus $status, string $label): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->id]);
    $currency = Currency::query()->create(['name' => 'Ruble', 'sign' => 'RUB', 'code' => 'RUB']);

    $component = Livewire::test(VariantsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
        ->callAction(TestAction::make('create')->table(), [
            'title' => 'Standard', 'slug' => 'standard', 'currency_id' => $currency->id, 'status' => $value, 'sort_order' => 0, 'is_active' => true,
        ])
        ->assertHasNoActionErrors();

    $variant = $product->variants()->firstOrFail();
    expect($variant->status)->toBe($status);
    $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'status' => $value]);
    $component->assertTableColumnFormattedStateSet('status', $label, $variant)
        ->mountAction(TestAction::make('edit')->table($variant))
        ->assertActionDataSet(['status' => $status])
        ->callMountedAction()
        ->assertHasNoActionErrors();
    expect($variant->fresh()->status)->toBe($status);
})->with([
    'in stock' => ['in_stock', ProductVariantStatus::InStock, 'В наличии'],
    'out of stock' => ['out_of_stock', ProductVariantStatus::OutOfStock, 'Нет в наличии'],
    'on order' => ['on_order', ProductVariantStatus::OnOrder, 'Под заказ'],
]);

it('rejects an invalid variant status', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->id]);
    $currency = Currency::query()->create(['name' => 'Ruble', 'sign' => 'RUB', 'code' => 'RUB']);

    Livewire::test(VariantsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
        ->callAction(TestAction::make('create')->table(), [
            'title' => 'Standard', 'slug' => 'standard', 'currency_id' => $currency->id, 'status' => 'invalid', 'sort_order' => 0, 'is_active' => true,
        ])
        ->assertHasActionErrors(['status']);

    expect($product->variants()->count())->toBe(0);
});

it('creates variant values with the product and variant identifiers', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->id]);
    $currency = Currency::query()->create(['name' => 'Ruble', 'sign' => 'RUB', 'code' => 'RUB']);
    $colour = Characteristic::query()->create(['title' => 'Colour', 'type' => 'list', 'is_multiple' => true]);
    $flag = Characteristic::query()->create(['title' => 'Assembly', 'type' => 'bool']);
    $tags = Characteristic::query()->create(['title' => 'Tags', 'type' => 'string', 'is_multiple' => true]);
    $red = $colour->options()->create(['value' => 'Red']);
    $blue = $colour->options()->create(['value' => 'Blue']);
    $category->characteristics()->attach($colour, ['is_variant' => true, 'is_required' => true]);
    $category->characteristics()->attach($flag, ['is_variant' => true, 'is_required' => true]);
    $category->characteristics()->attach($tags, ['is_variant' => true]);

    Livewire::test(VariantsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
        ->callAction(TestAction::make('create')->table(), [
            'title' => 'Standard', 'slug' => 'standard', 'currency_id' => $currency->id, 'status' => 'in_stock', 'sort_order' => 0, 'is_active' => true,
            'characteristic_values' => [$colour->id => [$red->id, $blue->id], $flag->id => '0', $tags->id => [['value' => 'Oak'], ['value' => 'Beech']]],
        ])
        ->assertHasNoActionErrors();

    $variant = $product->variants()->where('title', 'Standard')->firstOrFail();
    $scope = ['product_id' => $product->id, 'product_variant_id' => $variant->id];
    $this->assertDatabaseHas('product_characteristic_values', $scope + ['characteristic_id' => $colour->id, 'value_option_id' => $red->id]);
    $this->assertDatabaseHas('product_characteristic_values', $scope + ['characteristic_id' => $colour->id, 'value_option_id' => $blue->id]);
    $this->assertDatabaseHas('product_characteristic_values', $scope + ['characteristic_id' => $flag->id, 'value_bool' => false]);
    $this->assertDatabaseHas('product_characteristic_values', $scope + ['characteristic_id' => $tags->id, 'value_string' => 'Oak']);
    $this->assertDatabaseHas('product_characteristic_values', $scope + ['characteristic_id' => $tags->id, 'value_string' => 'Beech']);
});

it('loads and updates variant values without changing other records', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->id]);
    $currency = Currency::query()->create(['name' => 'Ruble', 'sign' => 'RUB', 'code' => 'RUB']);
    $colour = Characteristic::query()->create(['title' => 'Colour', 'type' => 'list']);
    $flag = Characteristic::query()->create(['title' => 'Assembly', 'type' => 'bool']);
    $legacy = Characteristic::query()->create(['title' => 'Previous category', 'type' => 'string']);
    $red = $colour->options()->create(['value' => 'Red']);
    $blue = $colour->options()->create(['value' => 'Blue']);
    $category->characteristics()->attach($colour, ['is_variant' => true, 'is_required' => true]);
    $category->characteristics()->attach($flag, ['is_variant' => true]);
    $variant = $product->variants()->create(['title' => 'Standard', 'slug' => 'standard', 'currency_id' => $currency->id, 'status' => 'in_stock']);
    $other = $product->variants()->create(['title' => 'Premium', 'slug' => 'premium', 'currency_id' => $currency->id, 'status' => 'in_stock']);
    $productValue = $product->characteristicValues()->create(['characteristic_id' => $colour->id, 'value_option_id' => $blue->id]);
    $otherValue = $other->characteristicValues()->create(['product_id' => $product->id, 'characteristic_id' => $colour->id, 'value_option_id' => $blue->id]);
    $variant->characteristicValues()->create(['product_id' => $product->id, 'characteristic_id' => $colour->id, 'value_option_id' => $red->id]);
    $variant->characteristicValues()->create(['product_id' => $product->id, 'characteristic_id' => $flag->id, 'value_bool' => false]);
    $legacyValue = $variant->characteristicValues()->create(['product_id' => $product->id, 'characteristic_id' => $legacy->id, 'value_string' => 'Keep']);

    Livewire::test(VariantsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
        ->mountAction(TestAction::make('edit')->table($variant))
        ->assertActionDataSet(["characteristic_values.{$colour->id}" => $red->id, "characteristic_values.{$flag->id}" => '0'])
        ->setActionData(['characteristic_values' => [$colour->id => $blue->id, $flag->id => '1']])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    $this->assertDatabaseHas('product_characteristic_values', ['id' => $productValue->id, 'value_option_id' => $blue->id]);
    $this->assertDatabaseHas('product_characteristic_values', ['id' => $otherValue->id, 'value_option_id' => $blue->id]);
    $this->assertDatabaseHas('product_characteristic_values', ['id' => $legacyValue->id, 'value_string' => 'Keep']);
    $this->assertDatabaseHas('product_characteristic_values', ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'characteristic_id' => $colour->id, 'value_option_id' => $blue->id]);
    $this->assertDatabaseHas('product_characteristic_values', ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'characteristic_id' => $flag->id, 'value_bool' => true]);
    $this->assertDatabaseMissing('product_characteristic_values', ['product_variant_id' => $variant->id, 'characteristic_id' => $colour->id, 'value_option_id' => $red->id]);
});

it('rejects missing required values and foreign list options', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->id]);
    $currency = Currency::query()->create(['name' => 'Ruble', 'sign' => 'RUB', 'code' => 'RUB']);
    $colour = Characteristic::query()->create(['title' => 'Colour', 'type' => 'list']);
    $other = Characteristic::query()->create(['title' => 'Material', 'type' => 'list']);
    $foreignOption = $other->options()->create(['value' => 'Wood']);
    $category->characteristics()->attach($colour, ['is_variant' => true, 'is_required' => true]);
    $data = ['title' => 'Standard', 'slug' => 'standard', 'currency_id' => $currency->id, 'status' => 'in_stock', 'sort_order' => 0, 'is_active' => true];

    $component = Livewire::test(VariantsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
        ->callAction(TestAction::make('create')->table(), $data)
        ->assertHasActionErrors(["characteristic_values.{$colour->id}" => 'required']);

    $component->setActionData(['characteristic_values' => [$colour->id => $foreignOption->id]])
        ->callMountedAction()
        ->assertHasActionErrors(["characteristic_values.{$colour->id}"]);

    expect($product->variants()->count())->toBe(0);
});

it('does not change variant or values when editing with invalid characteristics', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->id]);
    $currency = Currency::query()->create(['name' => 'Ruble', 'sign' => 'RUB', 'code' => 'RUB']);
    $weight = Characteristic::query()->create(['title' => 'Weight', 'type' => 'int']);
    $category->characteristics()->attach($weight, ['is_variant' => true, 'is_required' => true]);
    $variant = $product->variants()->create(['title' => 'Standard', 'slug' => 'standard', 'currency_id' => $currency->id, 'status' => 'in_stock']);
    $value = $variant->characteristicValues()->create(['product_id' => $product->id, 'characteristic_id' => $weight->id, 'value_int' => 12]);

    Livewire::test(VariantsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
        ->callAction(TestAction::make('edit')->table($variant), ['title' => 'Changed', 'characteristic_values' => [$weight->id => null]])
        ->assertHasActionErrors(["characteristic_values.{$weight->id}" => 'required']);

    $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'title' => 'Standard']);
    $this->assertDatabaseHas('product_characteristic_values', ['id' => $value->id, 'value_int' => 12]);
});

it('rolls back variant creation if saving a characteristic fails', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->id]);
    $currency = Currency::query()->create(['name' => 'Ruble', 'sign' => 'RUB', 'code' => 'RUB']);
    $weight = Characteristic::query()->create(['title' => 'Weight', 'type' => 'int']);
    $category->characteristics()->attach($weight, ['is_variant' => true]);
    $event = 'eloquent.creating: '.ProductCharacteristicValue::class;
    Event::listen($event, function (): void {
        throw new RuntimeException('Characteristic save failed');
    });

    try {
        expect(fn () => Livewire::test(VariantsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
            ->callAction(TestAction::make('create')->table(), [
                'title' => 'Standard', 'slug' => 'standard', 'currency_id' => $currency->id, 'status' => 'in_stock', 'sort_order' => 0, 'is_active' => true,
                'characteristic_values' => [$weight->id => 12],
            ]))->toThrow(RuntimeException::class, 'Characteristic save failed');
    } finally {
        Event::forget($event);
    }

    expect($product->variants()->count())->toBe(0);
    $this->assertDatabaseCount('product_characteristic_values', 0);
});
