<?php

use App\Filament\Resources\Manufacturers\Pages\CreateManufacturer;
use App\Filament\Resources\Manufacturers\Pages\EditManufacturer;
use App\Filament\Resources\Manufacturers\Pages\ListManufacturers;
use App\Models\Manufacturer;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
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

it('rejects duplicate manufacturer titles and slugs', function (): void {
    Manufacturer::query()->create([
        'title' => 'Northwind Equipment',
        'slug' => 'northwind-equipment',
    ]);

    Livewire::test(CreateManufacturer::class)
        ->fillForm([
            'title' => 'Northwind Equipment',
            'slug' => 'northwind-equipment',
        ])
        ->call('create')
        ->assertHasFormErrors([
            'title' => 'unique',
            'slug' => 'unique',
        ])
        ->assertNotNotified();

    $this->assertDatabaseCount('manufacturers', 1);
});

it('rejects manufacturer titles and slugs longer than their database columns', function (): void {
    Livewire::test(CreateManufacturer::class)
        ->fillForm([
            'title' => str_repeat('a', 256),
            'slug' => str_repeat('a', 256),
        ])
        ->call('create')
        ->assertHasFormErrors([
            'title' => 'max',
            'slug' => 'max',
        ])
        ->assertNotNotified();

    $this->assertDatabaseCount('manufacturers', 0);
});

it('creates and searches manufacturers', function (): void {
    Livewire::test(CreateManufacturer::class)
        ->fillForm([
            'title' => 'Northwind Equipment',
            'slug' => 'northwind-equipment',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $manufacturer = Manufacturer::query()->where('title', 'Northwind Equipment')->firstOrFail();

    $this->assertDatabaseHas('manufacturers', [
        'id' => $manufacturer->getKey(),
        'title' => 'Northwind Equipment',
        'slug' => 'northwind-equipment',
        'is_active' => true,
    ]);

    Livewire::test(ListManufacturers::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$manufacturer])
        ->searchTable('Northwind')
        ->assertCanSeeTableRecords([$manufacturer]);
});

it('updates and soft deletes a manufacturer', function (): void {
    $manufacturer = Manufacturer::query()->create([
        'title' => 'Old Manufacturer',
        'slug' => 'old-manufacturer',
        'is_active' => true,
    ]);

    $editManufacturer = Livewire::test(EditManufacturer::class, ['record' => $manufacturer->getKey()])
        ->fillForm([
            'title' => 'New Manufacturer',
            'slug' => 'new-manufacturer',
            'is_active' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('manufacturers', [
        'id' => $manufacturer->getKey(),
        'title' => 'New Manufacturer',
        'is_active' => false,
    ]);

    $editManufacturer->callAction(DeleteAction::class)
        ->assertNotified();

    $this->assertSoftDeleted($manufacturer);
});
