<?php

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\UserSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('allows roleless users into the panel but denies protected resources', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('filament.admin.pages.dashboard'))->assertOk();
    $this->actingAs($user)->get(route('filament.admin.resources.categories.index'))->assertForbidden();
    $this->actingAs($user)->get(route('filament.admin.pages.documentation'))->assertForbidden();
});

it('enforces the seeded catalog permissions and variant actions', function (string $role, array $expected): void {
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
    $this->seed([UserSeeder::class, PermissionSeeder::class]);
    $user = User::factory()->create();
    $user->assignRole($role);
    $category = new Category;
    $product = new Product;
    $variant = new ProductVariant;

    $gate = Gate::forUser($user);

    expect([
        $gate->allows('viewAny', Category::class),
        $gate->allows('create', Category::class),
        $gate->allows('delete', $category),
        $gate->allows('update', $product),
        $gate->allows('create', ProductVariant::class),
        $gate->allows('update', $variant),
        $gate->allows('delete', $variant),
        $gate->allows('restoreAny', ProductVariant::class),
        $gate->allows('viewAny', User::class),
        $gate->allows('viewAny', Role::class),
    ])->toBe($expected);
})->with([
    'content manager' => ['Контент-менеджер', [true, true, true, true, true, true, true, false, false, false]],
    'SEO' => ['СЕО', [true, true, false, true, true, true, false, false, false, false]],
    'economist' => ['Экономист', [true, false, false, true, false, true, false, false, false, false]],
    'administrator' => ['Администратор', [true, true, true, true, true, true, true, true, true, true]],
    'super admin' => ['Super Admin', [true, true, true, true, true, true, true, true, true, true]],
]);

it('denies access to resource pages without the corresponding permissions', function (): void {
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
    $this->seed([UserSeeder::class, PermissionSeeder::class]);
    $user = User::factory()->create();
    $user->assignRole('Экономист');

    $this->actingAs($user)->get(route('filament.admin.resources.categories.index'))->assertOk();
    $this->actingAs($user)->get(route('filament.admin.resources.categories.create'))->assertForbidden();
    $this->actingAs($user)->get(route('filament.admin.resources.users.index'))->assertForbidden();
});

it('enforces product permissions on variant relation manager actions', function (): void {
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
    $this->seed([UserSeeder::class, PermissionSeeder::class]);
    $user = User::factory()->create();
    $user->assignRole('Экономист');
    $this->actingAs($user);
    $category = Category::query()->create(['title' => 'Test', 'path' => '', 'depth' => 0]);
    $product = Product::query()->create(['title' => 'Test', 'category_id' => $category->id]);
    $currency = Currency::query()->create(['name' => 'Ruble', 'sign' => 'RUB', 'code' => 'RUB']);
    $variant = $product->variants()->create(['title' => 'Standard', 'slug' => 'standard', 'currency_id' => $currency->id, 'status' => 'in_stock']);

    Livewire::test(VariantsRelationManager::class, ['ownerRecord' => $product, 'pageClass' => EditProduct::class])
        ->assertActionHidden(TestAction::make('create')->table())
        ->assertActionVisible(TestAction::make('edit')->table($variant))
        ->assertActionHidden(TestAction::make('delete')->table($variant))
        ->call('mountAction', 'delete', [], ['table' => true, 'recordKey' => $variant->getKey()])
        ->call('callMountedAction');

    $this->assertModelExists($variant);
});
