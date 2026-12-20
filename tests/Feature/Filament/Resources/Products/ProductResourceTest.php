<?php

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Category;
use App\Models\Characteristic;
use App\Models\Currency;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToRetrieveMetadata;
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

it('creates and searches products', function (): void {
    $category = Category::query()->create([
        'title' => 'Office furniture',
        'path' => '',
        'depth' => 0,
    ]);
    $manufacturer = Manufacturer::query()->create([
        'title' => 'Northwind Equipment',
    ]);

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'title' => 'Ergonomic desk',
            'category_id' => $category->getKey(),
            'manufacturer_id' => $manufacturer->getKey(),
            'is_active' => true,
            'in_stock' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $product = Product::query()->where('title', 'Ergonomic desk')->firstOrFail();

    $this->assertDatabaseHas('products', [
        'id' => $product->getKey(),
        'title' => 'Ergonomic desk',
        'slug' => 'ergonomic-desk',
        'category_id' => $category->getKey(),
        'manufacturer_id' => $manufacturer->getKey(),
        'is_active' => true,
        'in_stock' => true,
    ]);

    Livewire::test(ListProducts::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$product])
        ->searchTable('Ergonomic')
        ->assertCanSeeTableRecords([$product]);
});

it('requires a title and category before creating a product', function (): void {
    Livewire::test(CreateProduct::class)
        ->call('create')
        ->assertHasFormErrors([
            'title' => 'required',
            'category_id' => 'required',
        ])
        ->assertNotNotified()
        ->assertNoRedirect();

    $this->assertDatabaseCount('products', 0);
});

it('creates category characteristics using the correct value types', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $colour = Characteristic::query()->create(['title' => 'Colour', 'type' => 'list', 'is_multiple' => true, 'sort_order' => 2]);
    $weight = Characteristic::query()->create(['title' => 'Weight', 'type' => 'int', 'is_multiple' => false, 'sort_order' => 1]);
    $variant = Characteristic::query()->create(['title' => 'Variant', 'type' => 'string']);
    $red = $colour->options()->create(['value' => 'Red']);
    $blue = $colour->options()->create(['value' => 'Blue']);
    $category->characteristics()->attach($colour, ['is_required' => true, 'is_variant' => false]);
    $category->characteristics()->attach($weight, ['is_required' => true, 'is_variant' => false]);
    $category->characteristics()->attach($variant, ['is_required' => false, 'is_variant' => true]);

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'title' => 'Desk', 'category_id' => $category->id, 'is_active' => true, 'in_stock' => true,
            'characteristic_values' => [$weight->id => '0', $colour->id => [$red->id, $blue->id]],
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $product = Product::query()->where('title', 'Desk')->firstOrFail();
    $this->assertDatabaseHas('product_characteristic_values', ['product_id' => $product->id, 'characteristic_id' => $weight->id, 'value_int' => 0, 'product_variant_id' => null]);
    $this->assertDatabaseHas('product_characteristic_values', ['product_id' => $product->id, 'characteristic_id' => $colour->id, 'value_option_id' => $red->id]);
    $this->assertDatabaseHas('product_characteristic_values', ['product_id' => $product->id, 'characteristic_id' => $colour->id, 'value_option_id' => $blue->id]);
    expect($product->characteristicValues()->count())->toBe(3);
});

it('requires only category characteristics marked required', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $required = Characteristic::query()->create(['title' => 'Weight', 'type' => 'int']);
    $optional = Characteristic::query()->create(['title' => 'Notes', 'type' => 'string']);
    $category->characteristics()->attach($required, ['is_required' => true]);
    $category->characteristics()->attach($optional, ['is_required' => false]);

    Livewire::test(CreateProduct::class)
        ->fillForm(['title' => 'Desk', 'category_id' => $category->id, 'in_stock' => true, 'is_active' => true])
        ->call('create')
        ->assertHasFormErrors(["characteristic_values.{$required->id}" => 'required'])
        ->assertNotNotified();

    $this->assertDatabaseCount('products', 0);
});

it('rejects list options belonging to a different characteristic', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $colour = Characteristic::query()->create(['title' => 'Colour', 'type' => 'list', 'is_multiple' => true]);
    $other = Characteristic::query()->create(['title' => 'Material', 'type' => 'list']);
    $option = $other->options()->create(['value' => 'Wood']);
    $category->characteristics()->attach($colour, ['is_required' => true]);

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'title' => 'Desk', 'category_id' => $category->id, 'in_stock' => true, 'is_active' => true,
            'characteristic_values' => [$colour->id => [$option->id]],
        ])
        ->call('create')
        ->assertHasFormErrors(["characteristic_values.{$colour->id}.0"])
        ->assertNotNotified();

    $this->assertDatabaseCount('products', 0);
});

it('requires confirmation before removing values from the previous category', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $newCategory = Category::query()->create(['title' => 'Electronics', 'path' => '', 'depth' => 0]);
    $characteristic = Characteristic::query()->create(['title' => 'Weight', 'type' => 'int']);
    $category->characteristics()->attach($characteristic);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->id]);
    $value = $product->characteristicValues()->create(['characteristic_id' => $characteristic->id, 'value_int' => 12]);

    $component = Livewire::test(EditProduct::class, ['record' => $product->id])
        ->fillForm(['category_id' => $newCategory->id])
        ->call('save')
        ->assertHasFormErrors(['confirm_discard_characteristics'])
        ->assertNotNotified();

    $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $category->id]);
    $this->assertDatabaseHas('product_characteristic_values', ['id' => $value->id, 'value_int' => 12]);

    $component->fillForm(['confirm_discard_characteristics' => true])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $newCategory->id]);
    $this->assertDatabaseMissing('product_characteristic_values', ['id' => $value->id]);
});

it('edits product values without changing variant values for the same option', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $colour = Characteristic::query()->create(['title' => 'Colour', 'type' => 'list']);
    $blue = $colour->options()->create(['value' => 'Blue']);
    $red = $colour->options()->create(['value' => 'Red']);
    $category->characteristics()->attach($colour, ['is_required' => true]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->id]);
    $currency = Currency::query()->create(['name' => 'Ruble', 'sign' => 'RUB', 'code' => 'RUB']);
    $variant = $product->variants()->create(['title' => 'Variant', 'slug' => 'variant', 'price' => 10, 'status' => 'in_stock', 'currency_id' => $currency->id]);
    $product->characteristicValues()->create(['characteristic_id' => $colour->id, 'value_option_id' => $blue->id]);
    $variantValue = $product->characteristicValues()->create([
        'characteristic_id' => $colour->id, 'product_variant_id' => $variant->id, 'value_option_id' => $red->id,
    ]);

    Livewire::test(EditProduct::class, ['record' => $product->id])
        ->assertFormSet(["characteristic_values.{$colour->id}" => $blue->id])
        ->fillForm(['characteristic_values' => [$colour->id => $red->id]])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('product_characteristic_values', ['id' => $variantValue->id, 'product_variant_id' => $variant->id, 'value_option_id' => $red->id]);
    $this->assertDatabaseHas('product_characteristic_values', ['product_id' => $product->id, 'product_variant_id' => null, 'characteristic_id' => $colour->id, 'value_option_id' => $red->id]);
    $this->assertDatabaseMissing('product_characteristic_values', ['product_id' => $product->id, 'product_variant_id' => null, 'value_option_id' => $blue->id]);
});

it('stores multiple text values and a false boolean', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $tags = Characteristic::query()->create(['title' => 'Tags', 'type' => 'string', 'is_multiple' => true]);
    $flag = Characteristic::query()->create(['title' => 'Assembly', 'type' => 'bool']);
    $category->characteristics()->attach($tags, ['is_required' => true]);
    $category->characteristics()->attach($flag, ['is_required' => true]);

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'title' => 'Desk', 'category_id' => $category->id, 'in_stock' => true, 'is_active' => true,
            'characteristic_values' => [$tags->id => [['value' => 'Oak'], ['value' => 'Beech']], $flag->id => '0'],
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $product = Product::query()->where('title', 'Desk')->firstOrFail();
    $this->assertDatabaseHas('product_characteristic_values', ['product_id' => $product->id, 'characteristic_id' => $tags->id, 'value_string' => 'Oak']);
    $this->assertDatabaseHas('product_characteristic_values', ['product_id' => $product->id, 'characteristic_id' => $tags->id, 'value_string' => 'Beech']);
    $this->assertDatabaseHas('product_characteristic_values', ['product_id' => $product->id, 'characteristic_id' => $flag->id, 'value_bool' => 0]);

    Livewire::test(EditProduct::class, ['record' => $product->id])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect($product->characteristicValues()->where('characteristic_id', $tags->id)->orderBy('value_string')->pluck('value_string')->all())
        ->toBe(['Beech', 'Oak']);
});

it('displays category characteristics in characteristic sort order without variant fields', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $later = Characteristic::query()->create(['title' => 'Later characteristic', 'type' => 'string', 'sort_order' => 20]);
    $earlier = Characteristic::query()->create(['title' => 'Earlier characteristic', 'type' => 'string', 'sort_order' => 1]);
    $variant = Characteristic::query()->create(['title' => 'Variant characteristic', 'type' => 'string']);
    $category->characteristics()->attach($later);
    $category->characteristics()->attach($earlier);
    $category->characteristics()->attach($variant, ['is_variant' => true]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->id]);

    Livewire::test(EditProduct::class, ['record' => $product->id])
        ->assertSeeInOrder(['Earlier characteristic', 'Later characteristic'])
        ->assertDontSee('Variant characteristic');
});

it('asks for confirmation before discarding unsaved characteristic values on category change', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $newCategory = Category::query()->create(['title' => 'Electronics', 'path' => '', 'depth' => 0]);
    $weight = Characteristic::query()->create(['title' => 'Weight', 'type' => 'int']);
    $category->characteristics()->attach($weight);

    $component = Livewire::test(CreateProduct::class)
        ->fillForm([
            'title' => 'Desk', 'category_id' => $category->id, 'in_stock' => true, 'is_active' => true,
            'characteristic_values' => [$weight->id => 10],
        ])
        ->fillForm(['category_id' => $newCategory->id])
        ->call('create')
        ->assertHasFormErrors(['confirm_discard_characteristics']);

    $this->assertDatabaseCount('products', 0);

    $component->fillForm(['confirm_discard_characteristics' => true])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('products', ['title' => 'Desk', 'category_id' => $newCategory->id]);
    $this->assertDatabaseCount('product_characteristic_values', 0);
});

it('preserves shared characteristic values after changing category', function (): void {
    $oldCategory = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $newCategory = Category::query()->create(['title' => 'Office', 'path' => '', 'depth' => 0]);
    $shared = Characteristic::query()->create(['title' => 'Colour', 'type' => 'string']);
    $removed = Characteristic::query()->create(['title' => 'Weight', 'type' => 'int']);
    $oldCategory->characteristics()->attach([$shared->id, $removed->id]);
    $newCategory->characteristics()->attach($shared);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $oldCategory->id]);
    $product->characteristicValues()->create(['characteristic_id' => $shared->id, 'value_string' => 'Blue']);
    $product->characteristicValues()->create(['characteristic_id' => $removed->id, 'value_int' => 10]);

    Livewire::test(EditProduct::class, ['record' => $product->id])
        ->fillForm(['category_id' => $newCategory->id, 'confirm_discard_characteristics' => true])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('product_characteristic_values', ['product_id' => $product->id, 'characteristic_id' => $shared->id, 'value_string' => 'Blue']);
    $this->assertDatabaseMissing('product_characteristic_values', ['product_id' => $product->id, 'characteristic_id' => $removed->id]);
});

it('enforces unique list options within the product scope', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $colour = Characteristic::query()->create(['title' => 'Colour', 'type' => 'list']);
    $blue = $colour->options()->create(['value' => 'Blue']);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->id]);
    $product->characteristicValues()->create(['characteristic_id' => $colour->id, 'value_option_id' => $blue->id]);

    expect(fn () => $product->characteristicValues()->create(['characteristic_id' => $colour->id, 'value_option_id' => $blue->id]))
        ->toThrow(QueryException::class);

    expect($product->characteristicValues()->count())->toBe(1);
});

it('validates and saves decimal values with up to four fractional digits', function (): void {
    $category = Category::query()->create(['title' => 'Furniture', 'path' => '', 'depth' => 0]);
    $length = Characteristic::query()->create(['title' => 'Length', 'type' => 'decimal']);
    $category->characteristics()->attach($length, ['is_required' => true]);
    $component = Livewire::test(CreateProduct::class)
        ->fillForm([
            'title' => 'Desk', 'category_id' => $category->id, 'in_stock' => true, 'is_active' => true,
            'characteristic_values' => [$length->id => '12.12345'],
        ])
        ->call('create')
        ->assertHasFormErrors(["characteristic_values.{$length->id}"]);

    $component->fillForm(['characteristic_values' => [$length->id => '12.1234']])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $product = Product::query()->where('title', 'Desk')->firstOrFail();
    $this->assertDatabaseHas('product_characteristic_values', ['product_id' => $product->id, 'characteristic_id' => $length->id, 'value_decimal' => '12.1234']);
});

it('creates product images with their metadata and order', function (): void {
    Storage::fake('public');
    $category = Category::query()->create([
        'title' => 'Office furniture',
        'path' => '',
        'depth' => 0,
    ]);

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'title' => 'Desk',
            'category_id' => $category->getKey(),
            'is_active' => true,
            'in_stock' => true,
            'images' => [
                ['file_path' => [UploadedFile::fake()->image('front.jpg')], 'alt' => 'Front view', 'is_main' => true],
                ['file_path' => [UploadedFile::fake()->image('side.jpg')], 'alt' => 'Side view', 'is_main' => false],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $product = Product::query()->where('title', 'Desk')->firstOrFail();
    $images = $product->images()->orderBy('sort_order')->get();

    expect($images)->toHaveCount(2)
        ->and($images[0]->alt)->toBe('Front view')
        ->and((bool) $images[0]->is_main)->toBeTrue()
        ->and($images[0]->sort_order)->toBe(1)
        ->and($images[1]->alt)->toBe('Side view')
        ->and((bool) $images[1]->is_main)->toBeFalse()
        ->and($images[1]->sort_order)->toBe(2);
    Storage::disk('public')->assertExists([$images[0]->file_path, $images[1]->file_path]);
});

it('edits, reorders and removes product images without affecting other products', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('products/front.jpg', 'front');
    Storage::disk('public')->put('products/side.jpg', 'side');
    Storage::disk('public')->put('products/other.jpg', 'other');
    $category = Category::query()->create(['title' => 'Office furniture', 'path' => '', 'depth' => 0]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->getKey()]);
    $otherProduct = Product::query()->create(['title' => 'Chair', 'category_id' => $category->getKey()]);
    $front = $product->images()->create(['file_path' => 'products/front.jpg', 'alt' => 'Front', 'is_main' => true, 'sort_order' => 1]);
    $side = $product->images()->create(['file_path' => 'products/side.jpg', 'alt' => 'Side', 'is_main' => false, 'sort_order' => 2]);
    $other = $otherProduct->images()->create(['file_path' => 'products/other.jpg', 'alt' => 'Other', 'is_main' => true, 'sort_order' => 1]);

    $component = Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->fillForm(['images' => [
            "record-{$side->id}" => ['file_path' => ['products/side.jpg'], 'alt' => 'Updated side', 'is_main' => true],
            ['file_path' => [UploadedFile::fake()->image('back.jpg')], 'alt' => 'Back', 'is_main' => false],
        ]]);
    $images = $component->get('data.images');
    unset($images["record-{$front->id}"]);
    $images = ["record-{$side->id}" => $images["record-{$side->id}"]] + $images;

    $component->set('data.images', $images)
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertSoftDeleted($front);
    $this->assertDatabaseHas('product_images', [
        'id' => $side->id, 'product_id' => $product->id, 'alt' => 'Updated side', 'is_main' => true, 'sort_order' => 1,
    ]);
    $this->assertDatabaseHas('product_images', [
        'product_id' => $product->id, 'alt' => 'Back', 'is_main' => false, 'sort_order' => 2, 'deleted_at' => null,
    ]);
    $this->assertDatabaseHas('product_images', ['id' => $other->id, 'alt' => 'Other', 'deleted_at' => null]);
    Storage::disk('public')->assertExists([$front->file_path, $side->file_path, $other->file_path]);
    Storage::disk('public')->assertExists($product->images()->where('alt', 'Back')->firstOrFail()->file_path);
});

it('replaces an existing image while preserving its record', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('products/old.jpg', 'old');
    $category = Category::query()->create(['title' => 'Office furniture', 'path' => '', 'depth' => 0]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->getKey()]);
    $image = $product->images()->create(['file_path' => 'products/old.jpg', 'alt' => 'Old', 'is_main' => true]);

    Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->fillForm(['images' => [
            "record-{$image->id}" => [
                'file_path' => [UploadedFile::fake()->image('new.jpg')],
                'alt' => 'New',
                'is_main' => true,
            ],
        ]])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $image->refresh();
    expect($image->alt)->toBe('New')
        ->and($image->file_path)->not->toBe('products/old.jpg')
        ->and($product->images()->count())->toBe(1);
    Storage::disk('public')->assertExists([$image->file_path, 'products/old.jpg']);
});

it('rejects invalid images and duplicate main images', function (): void {
    Storage::fake('public');
    $category = Category::query()->create(['title' => 'Office furniture', 'path' => '', 'depth' => 0]);

    $component = Livewire::test(CreateProduct::class)
        ->fillForm([
            'title' => 'Desk',
            'category_id' => $category->getKey(),
            'is_active' => true,
            'in_stock' => true,
            'images' => [
                ['file_path' => [UploadedFile::fake()->create('document.pdf', 10, 'application/pdf')], 'alt' => str_repeat('a', 256), 'is_main' => true],
                ['file_path' => [UploadedFile::fake()->image('side.jpg')], 'alt' => 'Side', 'is_main' => true],
            ],
        ]);
    $images = $component->get('data.images');
    $images[0]['is_main'] = true;
    $images[1]['is_main'] = true;

    $component->set('data.images', $images)
        ->call('create')
        ->assertHasFormErrors([
            'images.0.file_path',
            'images.0.alt' => 'max',
            'images.0.is_main',
        ])
        ->assertNotNotified();

    $this->assertDatabaseCount('products', 0);
    $this->assertDatabaseCount('product_images', 0);
});

it('creates product documents with the stored file type and size', function (): void {
    Storage::fake('public');
    $category = Category::query()->create(['title' => 'Office furniture', 'path' => '', 'depth' => 0]);

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'title' => 'Desk',
            'category_id' => $category->getKey(),
            'is_active' => true,
            'in_stock' => true,
            'documents' => [
                ['file_path' => [UploadedFile::fake()->createWithContent('manual.pdf', '%PDF-1.4')], 'title' => 'Manual'],
                ['file_path' => [UploadedFile::fake()->createWithContent('notes.txt', 'document')], 'title' => 'Notes'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $product = Product::query()->where('title', 'Desk')->firstOrFail();
    $documents = $product->documents()->orderBy('sort_order')->get();

    expect($documents)->toHaveCount(2);
    $this->assertDatabaseHas('product_documents', [
        'id' => $documents[0]->id, 'product_id' => $product->id, 'title' => 'Manual',
        'file_type' => 'pdf', 'file_size' => 8, 'sort_order' => 1,
    ]);
    $this->assertDatabaseHas('product_documents', [
        'id' => $documents[1]->id, 'product_id' => $product->id, 'title' => 'Notes',
        'file_type' => 'txt', 'file_size' => 8, 'sort_order' => 2,
    ]);
    Storage::disk('public')->assertExists([$documents[0]->file_path, $documents[1]->file_path]);
});

it('updates document metadata when replacing a file', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('documents/old.pdf', '%PDF-1.4');
    $category = Category::query()->create(['title' => 'Office furniture', 'path' => '', 'depth' => 0]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->getKey()]);
    $document = $product->documents()->create([
        'title' => 'Old', 'file_path' => 'documents/old.pdf', 'file_type' => 'pdf', 'file_size' => 8,
    ]);

    Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->fillForm(['documents' => [
            "record-{$document->id}" => [
                'file_path' => [UploadedFile::fake()->createWithContent('replacement.txt', 'replacement')],
                'title' => 'Updated',
            ],
        ]])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $document->refresh();
    $this->assertDatabaseHas('product_documents', [
        'id' => $document->id, 'product_id' => $product->id, 'title' => 'Updated',
        'file_type' => 'txt', 'file_size' => 11,
    ]);
    expect($document->file_path)->not->toBe('documents/old.pdf')
        ->and($product->documents()->count())->toBe(1);
    Storage::disk('public')->assertExists([$document->file_path, 'documents/old.pdf']);
});

it('requires a file and title for a document', function (): void {
    Storage::fake('public');
    $category = Category::query()->create(['title' => 'Office furniture', 'path' => '', 'depth' => 0]);

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'title' => 'Desk', 'category_id' => $category->getKey(), 'is_active' => true, 'in_stock' => true,
            'documents' => [['file_path' => [], 'title' => null]],
        ])
        ->call('create')
        ->assertHasFormErrors(['documents.0.file_path' => 'required', 'documents.0.title' => 'required'])
        ->assertNotNotified();

    $this->assertDatabaseCount('products', 0);
    $this->assertDatabaseCount('product_documents', 0);
    Storage::disk('public')->assertDirectoryEmpty('documents');
});

it('normalizes and stores an existing document extension at the length limit', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('documents/manual.ABCDEFGHIJKLMNOP', 'manual');
    $category = Category::query()->create(['title' => 'Office furniture', 'path' => '', 'depth' => 0]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->getKey()]);
    $document = $product->documents()->create([
        'title' => 'Manual', 'file_path' => 'documents/manual.ABCDEFGHIJKLMNOP',
    ]);

    Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('product_documents', [
        'id' => $document->id, 'file_type' => 'abcdefghijklmnop', 'file_size' => 6,
    ]);
    Storage::disk('public')->assertExists('documents/manual.ABCDEFGHIJKLMNOP');
});

it('rejects a document with an invalid stored extension', function (string $path): void {
    Storage::fake('public');
    Storage::disk('public')->put($path, 'manual');
    $category = Category::query()->create(['title' => 'Office furniture', 'path' => '', 'depth' => 0]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->getKey()]);
    $document = $product->documents()->create([
        'title' => 'Manual', 'file_path' => $path, 'file_type' => 'old', 'file_size' => 7,
    ]);
    $component = Livewire::test(EditProduct::class, ['record' => $product->getKey()]);

    expect(fn () => $component->call('save'))
        ->toThrow(RuntimeException::class, 'Не удалось определить тип документа.');

    $this->assertDatabaseHas('product_documents', [
        'id' => $document->id, 'file_path' => $path, 'file_type' => 'old', 'file_size' => 7,
    ]);
    Storage::disk('public')->assertExists($path);
})->with([
    'no extension' => ['documents/manual'],
    'extension longer than 16 characters' => ['documents/manual.abcdefghijklmnopq'],
]);

it('does not save document metadata when the stored file is missing', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('documents/manual.pdf', 'manual');
    $category = Category::query()->create(['title' => 'Office furniture', 'path' => '', 'depth' => 0]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->getKey()]);
    $document = $product->documents()->create([
        'title' => 'Manual', 'file_path' => 'documents/manual.pdf', 'file_type' => 'pdf', 'file_size' => 6,
    ]);
    $component = Livewire::test(EditProduct::class, ['record' => $product->getKey()]);
    Storage::disk('public')->delete('documents/manual.pdf');

    expect(fn () => $component->call('save'))->toThrow(UnableToRetrieveMetadata::class);

    $this->assertDatabaseHas('product_documents', [
        'id' => $document->id, 'file_path' => 'documents/manual.pdf', 'file_type' => 'pdf', 'file_size' => 6,
    ]);
    Storage::disk('public')->assertMissing('documents/manual.pdf');
});

it('rejects document metadata when the stored file exceeds the database size limit', function (): void {
    $disk = Storage::fake('public');
    $disk->put('documents/manual.pdf', 'manual');
    $category = Category::query()->create(['title' => 'Office furniture', 'path' => '', 'depth' => 0]);
    $product = Product::query()->create(['title' => 'Desk', 'category_id' => $category->getKey()]);
    $document = $product->documents()->create([
        'title' => 'Manual', 'file_path' => 'documents/manual.pdf', 'file_type' => 'pdf', 'file_size' => 6,
    ]);
    $component = Livewire::test(EditProduct::class, ['record' => $product->getKey()]);
    $oversizedDisk = Mockery::mock($disk)->makePartial();
    $oversizedDisk->shouldReceive('size')->with('documents/manual.pdf')->andReturn(4_294_967_296);
    Storage::set('public', $oversizedDisk);

    expect(fn () => $component->call('save'))
        ->toThrow(RuntimeException::class, 'Размер документа превышает допустимый.');

    $this->assertDatabaseHas('product_documents', [
        'id' => $document->id, 'file_type' => 'pdf', 'file_size' => 6,
    ]);
    $disk->assertExists('documents/manual.pdf');
});

it('rejects invalid related records and metadata longer than their database columns', function (): void {
    Livewire::test(CreateProduct::class)
        ->fillForm([
            'title' => 'Desk',
            'category_id' => 999,
            'manufacturer_id' => 998,
            'meta_title' => str_repeat('a', 256),
            'meta_description' => str_repeat('a', 501),
            'is_active' => true,
            'in_stock' => false,
        ])
        ->call('create')
        ->assertHasFormErrors([
            'category_id',
            'manufacturer_id',
            'meta_title' => 'max',
            'meta_description' => 'max',
        ])
        ->assertNotNotified();

    $this->assertDatabaseCount('products', 0);
});

it('updates, restores, and force deletes a product', function (): void {
    $category = Category::query()->create([
        'title' => 'Office furniture',
        'path' => '',
        'depth' => 0,
    ]);
    $product = Product::query()->create([
        'title' => 'Old desk',
        'category_id' => $category->getKey(),
        'is_active' => true,
        'in_stock' => false,
    ]);

    $editProduct = Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->fillForm([
            'title' => 'Updated desk',
            'category_id' => $category->getKey(),
            'manufacturer_id' => null,
            'is_active' => false,
            'in_stock' => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('products', [
        'id' => $product->getKey(),
        'title' => 'Updated desk',
        'is_active' => false,
        'in_stock' => true,
    ]);

    $editProduct->callAction(DeleteAction::class)
        ->assertNotified();

    $this->assertSoftDeleted($product);

    Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->assertOk()
        ->callAction(RestoreAction::class)
        ->assertNotified();

    $this->assertDatabaseHas('products', [
        'id' => $product->getKey(),
        'deleted_at' => null,
    ]);

    Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->callAction(DeleteAction::class)
        ->assertNotified();

    Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->callAction(ForceDeleteAction::class)
        ->assertNotified();

    $this->assertDatabaseMissing('products', ['id' => $product->getKey()]);
});
