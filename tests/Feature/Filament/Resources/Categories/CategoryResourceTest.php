<?php

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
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

function createCategoryRecord(array $attributes = []): Category
{
    $id = DB::table('categories')->insertGetId([
        'title' => 'Storage cabinets',
        'slug' => 'storage-cabinets',
        'path' => '1/',
        'depth' => 0,
        'is_active' => true,
        'sort_order' => 0,
        'created_at' => now(),
        'updated_at' => now(),
        ...$attributes,
    ]);

    return Category::query()->findOrFail($id);
}

it('lists and searches categories', function (): void {
    $matchingCategory = createCategoryRecord();
    $otherCategory = createCategoryRecord([
        'title' => 'Office chairs',
        'slug' => 'office-chairs',
    ]);

    Livewire::test(ListCategories::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$matchingCategory, $otherCategory])
        ->searchTable('Storage')
        ->assertCanSeeTableRecords([$matchingCategory])
        ->assertCanNotSeeTableRecords([$otherCategory]);
});

it('requires a title before a category can be created', function (): void {
    Livewire::test(CreateCategory::class)
        ->call('create')
        ->assertHasFormErrors(['title' => 'required'])
        ->assertNoRedirect();

    $this->assertDatabaseCount('categories', 0);
});

it('rejects category titles and slugs longer than their database columns', function (): void {
    Livewire::test(CreateCategory::class)
        ->fillForm([
            'title' => str_repeat('a', 256),
            'slug' => str_repeat('a', 256),
            'sort_order' => 0,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors([
            'title' => 'max',
            'slug' => 'max',
        ])
        ->assertNotNotified();

    $this->assertDatabaseCount('categories', 0);
});

it('rejects duplicate category titles and slugs', function (): void {
    createCategoryRecord();

    Livewire::test(CreateCategory::class)
        ->fillForm([
            'title' => 'Storage cabinets',
            'slug' => 'storage-cabinets',
            'sort_order' => 0,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors([
            'title' => 'unique',
            'slug' => 'unique',
        ])
        ->assertNotNotified();

    $this->assertDatabaseCount('categories', 1);
});

it('rejects non-integer category sort orders', function (string $sortOrder): void {
    Livewire::test(CreateCategory::class)
        ->fillForm([
            'title' => 'New category',
            'slug' => 'new-category',
            'sort_order' => $sortOrder,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['sort_order' => 'integer'])
        ->assertNotNotified();

    $this->assertDatabaseCount('categories', 0);
})->with([
    'fraction' => '1.5',
    'text' => 'invalid',
]);

it('allows a category to keep its title and slug when edited', function (): void {
    $category = createCategoryRecord();

    Livewire::test(EditCategory::class, ['record' => $category->id])
        ->fillForm(['sort_order' => 1])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'title' => 'Storage cabinets',
        'slug' => 'storage-cabinets',
        'sort_order' => 1,
    ]);
});

it('creates a root category with its own path and zero depth', function (): void {
    Livewire::test(CreateCategory::class)
        ->fillForm([
            'title' => 'Root',
            'slug' => 'root',
            'parent_id' => null,
            'sort_order' => 0,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $category = Category::query()->where('slug', 'root')->firstOrFail();

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'path' => $category->id.'/',
        'depth' => 0,
    ]);
});

it('creates a category under a nested parent', function (): void {
    createCategoryRecord(['id' => 10, 'title' => 'Root', 'slug' => 'root', 'path' => '10/']);
    $parent = createCategoryRecord([
        'id' => 20, 'title' => 'Parent', 'slug' => 'parent', 'path' => '10/20/', 'depth' => 1,
    ]);

    Livewire::test(CreateCategory::class)
        ->fillForm([
            'title' => 'Child',
            'slug' => 'child',
            'parent_id' => $parent->id,
            'sort_order' => 0,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $category = Category::query()->where('slug', 'child')->firstOrFail();

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'path' => '10/20/'.$category->id.'/',
        'depth' => 2,
    ]);
});

it('does not create a category when its path would exceed the column limit', function (): void {
    $parent = createCategoryRecord([
        'id' => 10,
        'title' => 'Parent',
        'slug' => 'parent',
        'path' => str_repeat('1/', 248).'10/',
        'depth' => 248,
    ]);

    Livewire::test(CreateCategory::class)
        ->fillForm([
            'title' => 'Child',
            'slug' => 'child',
            'parent_id' => $parent->id,
            'sort_order' => 0,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['parent_id'])
        ->assertNotNotified();

    $this->assertDatabaseCount('categories', 1);
    $this->assertDatabaseMissing('categories', ['slug' => 'child']);
});

it('rejects a nonexistent parent when creating a category', function (): void {
    Livewire::test(CreateCategory::class)
        ->fillForm([
            'title' => 'Child',
            'slug' => 'child',
            'parent_id' => 999,
            'sort_order' => 0,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['parent_id'])
        ->assertNotNotified();

    $this->assertDatabaseCount('categories', 0);
});

it('fills the parent field from the category path', function (): void {
    $root = createCategoryRecord(['id' => 10, 'title' => 'Root', 'slug' => 'root', 'path' => '10/']);
    $child = createCategoryRecord([
        'id' => 20, 'title' => 'Child', 'slug' => 'child', 'path' => '10/20/', 'depth' => 1,
    ]);

    Livewire::test(EditCategory::class, ['record' => $root->id])
        ->assertSchemaStateSet(['parent_id' => null]);

    Livewire::test(EditCategory::class, ['record' => $child->id])
        ->assertSchemaStateSet(['parent_id' => $root->id]);
});

it('updates descendant paths and depths when moving a category', function (): void {
    $root = createCategoryRecord(['id' => 10, 'title' => 'Root', 'slug' => 'root', 'path' => '10/']);
    $category = createCategoryRecord([
        'id' => 20, 'title' => 'Category', 'slug' => 'category', 'path' => '10/20/', 'depth' => 1,
    ]);
    $child = createCategoryRecord([
        'id' => 30, 'title' => 'Child', 'slug' => 'child', 'path' => '10/20/30/', 'depth' => 2,
    ]);
    $grandchild = createCategoryRecord([
        'id' => 40, 'title' => 'Grandchild', 'slug' => 'grandchild', 'path' => '10/20/30/40/', 'depth' => 3,
    ]);
    $sibling = createCategoryRecord([
        'id' => 200, 'title' => 'Sibling', 'slug' => 'sibling', 'path' => '10/200/', 'depth' => 1,
    ]);
    $grandchild->delete();

    Livewire::test(EditCategory::class, ['record' => $category->id])
        ->fillForm(['parent_id' => null])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('categories', ['id' => $root->id, 'path' => '10/', 'depth' => 0]);
    $this->assertDatabaseHas('categories', ['id' => $category->id, 'path' => '20/', 'depth' => 0]);
    $this->assertDatabaseHas('categories', ['id' => $child->id, 'path' => '20/30/', 'depth' => 1]);
    $this->assertDatabaseHas('categories', ['id' => $grandchild->id, 'path' => '20/30/40/', 'depth' => 2]);
    $this->assertDatabaseHas('categories', ['id' => $sibling->id, 'path' => '10/200/', 'depth' => 1]);
});

it('moves a root category beneath another category', function (): void {
    $parent = createCategoryRecord(['id' => 10, 'title' => 'Parent', 'slug' => 'parent', 'path' => '10/']);
    $category = createCategoryRecord(['id' => 20, 'title' => 'Category', 'slug' => 'category', 'path' => '20/']);

    Livewire::test(EditCategory::class, ['record' => $category->id])
        ->fillForm(['parent_id' => $parent->id])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('categories', ['id' => $category->id, 'path' => '10/20/', 'depth' => 1]);
});

it('does not move a subtree when a descendant path would exceed the column limit', function (): void {
    $parent = createCategoryRecord([
        'id' => 10,
        'title' => 'Parent',
        'slug' => 'parent',
        'path' => str_repeat('1/', 247).'10/',
        'depth' => 247,
    ]);
    $category = createCategoryRecord(['id' => 20, 'title' => 'Category', 'slug' => 'category', 'path' => '20/']);
    $child = createCategoryRecord([
        'id' => 30, 'title' => 'Child', 'slug' => 'child', 'path' => '20/30/', 'depth' => 1,
    ]);

    Livewire::test(EditCategory::class, ['record' => $category->id])
        ->fillForm(['parent_id' => $parent->id, 'title' => 'Changed'])
        ->call('save')
        ->assertHasFormErrors(['parent_id'])
        ->assertNotNotified();

    $this->assertDatabaseHas('categories', [
        'id' => $category->id, 'title' => 'Category', 'path' => '20/', 'depth' => 0,
    ]);
    $this->assertDatabaseHas('categories', ['id' => $child->id, 'path' => '20/30/', 'depth' => 1]);
});

it('rejects a category or its descendant as its parent', function (int $parentId): void {
    $category = createCategoryRecord(['id' => 10, 'title' => 'Category', 'slug' => 'category', 'path' => '10/']);
    $child = createCategoryRecord([
        'id' => 20, 'title' => 'Child', 'slug' => 'child', 'path' => '10/20/', 'depth' => 1,
    ]);

    Livewire::test(EditCategory::class, ['record' => $category->id])
        ->fillForm(['parent_id' => $parentId, 'title' => 'Changed', 'sort_order' => 4])
        ->call('save')
        ->assertHasFormErrors(['parent_id'])
        ->assertNotNotified();

    $this->assertDatabaseHas('categories', [
        'id' => $category->id, 'title' => 'Category', 'path' => '10/', 'depth' => 0, 'sort_order' => 0,
    ]);
    $this->assertDatabaseHas('categories', ['id' => $child->id, 'path' => '10/20/', 'depth' => 1]);
})->with(['itself' => 10, 'descendant' => 20]);

it('updates and soft deletes a category', function (): void {
    $category = createCategoryRecord();

    $editCategory = Livewire::test(EditCategory::class, ['record' => $category->getKey()])
        ->fillForm([
            'title' => 'Updated storage cabinets',
            'slug' => 'updated-storage-cabinets',
            'sort_order' => 3,
            'is_active' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('categories', [
        'id' => $category->getKey(),
        'title' => 'Updated storage cabinets',
        'sort_order' => 3,
        'is_active' => false,
    ]);

    $editCategory->callAction(DeleteAction::class)
        ->assertNotified()
        ->assertRedirect();

    $this->assertSoftDeleted($category);
});
