<?php

use App\Filament\Resources\Characteristics\Pages\CreateCharacteristic;
use App\Filament\Resources\Characteristics\Pages\EditCharacteristic;
use App\Filament\Resources\Characteristics\Pages\ListCharacteristics;
use App\Models\Characteristic;
use App\Models\Measure;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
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

it('displays the label of each characteristic type in the table', function (string $type, string $label): void {
    $characteristic = Characteristic::query()->create([
        'title' => 'Characteristic',
        'type' => $type,
    ]);

    Livewire::test(ListCharacteristics::class)
        ->assertTableColumnFormattedStateSet('type', $label, record: $characteristic);
})->with([
    'integer' => ['int', 'Целое число'],
    'decimal' => ['decimal', 'Дробное число'],
    'text' => ['string', 'Текст'],
    'list' => ['list', 'Список'],
    'boolean' => ['bool', 'Булево значение'],
]);

it('rejects characteristic titles longer than their database column and unknown types', function (): void {
    Livewire::test(CreateCharacteristic::class)
        ->fillForm([
            'title' => str_repeat('a', 256),
            'type' => 'unknown',
            'sort_order' => 0,
            'is_active' => true,
            'is_multiple' => false,
        ])
        ->call('create')
        ->assertHasFormErrors([
            'title' => 'max',
            'type',
        ])
        ->assertNotNotified();

    $this->assertDatabaseCount('characteristics', 0);
});

it('creates a characteristic without an optional measure', function (): void {
    Livewire::test(CreateCharacteristic::class)
        ->fillForm([
            'title' => 'Warranty period',
            'type' => 'int',
            'sort_order' => 0,
            'is_active' => true,
            'is_multiple' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('characteristics', [
        'title' => 'Warranty period',
        'measure_id' => null,
    ]);
});

it('rejects a non-integer characteristic sort order', function (string $sortOrder): void {
    Livewire::test(CreateCharacteristic::class)
        ->fillForm([
            'title' => 'Warranty period',
            'type' => 'int',
            'sort_order' => $sortOrder,
            'is_active' => true,
            'is_multiple' => false,
        ])
        ->call('create')
        ->assertHasFormErrors(['sort_order' => 'integer'])
        ->assertNotNotified();

    $this->assertDatabaseCount('characteristics', 0);
})->with([
    'fraction' => '1.5',
    'text' => 'invalid',
]);

it('rejects duplicate values in a characteristic option list', function (): void {
    Livewire::test(CreateCharacteristic::class)
        ->fillForm([
            'title' => 'Fabric',
            'type' => 'list',
            'options' => [
                ['value' => 'Cotton'],
                ['value' => 'Cotton'],
            ],
            'sort_order' => 0,
            'is_active' => true,
            'is_multiple' => false,
        ])
        ->call('create')
        ->assertHasFormErrors(['options'])
        ->assertNotNotified();

    $this->assertDatabaseCount('characteristics', 0);
});

it('creates and lists characteristics', function (): void {
    $measure = Measure::query()->create([
        'title' => 'Millimeter',
        'sign' => 'mm',
    ]);

    Livewire::test(CreateCharacteristic::class)
        ->fillForm([
            'title' => 'Panel thickness',
            'measure_id' => $measure->getKey(),
            'sort_order' => 2,
            'is_active' => true,
            'is_multiple' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $characteristic = Characteristic::query()->where('title', 'Panel thickness')->firstOrFail();

    $this->assertDatabaseHas('characteristics', [
        'id' => $characteristic->getKey(),
        'title' => 'Panel thickness',
        'measure_id' => $measure->getKey(),
        'sort_order' => 2,
    ]);

    Livewire::test(ListCharacteristics::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$characteristic])
        ->searchTable('Panel')
        ->assertCanSeeTableRecords([$characteristic]);
});

it('updates, restores, and force deletes a characteristic', function (): void {
    $measure = Measure::query()->create([
        'title' => 'Centimeter',
        'sign' => 'cm',
    ]);
    $characteristic = Characteristic::query()->create([
        'title' => 'Panel width',
        'type' => 'int',
        'measure_id' => $measure->getKey(),
        'is_active' => true,
        'is_multiple' => false,
        'sort_order' => 0,
    ]);

    Livewire::test(EditCharacteristic::class, ['record' => $characteristic->getKey()])
        ->fillForm([
            'title' => 'Updated panel width',
            'measure_id' => $measure->getKey(),
            'sort_order' => 4,
            'is_active' => true,
            'is_multiple' => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified()
        ->callAction(DeleteAction::class)
        ->assertNotified();

    $this->assertSoftDeleted($characteristic);

    Livewire::test(EditCharacteristic::class, ['record' => $characteristic->getKey()])
        ->assertOk()
        ->callAction(RestoreAction::class)
        ->assertNotified();

    $this->assertDatabaseHas('characteristics', [
        'id' => $characteristic->getKey(),
        'title' => 'Updated panel width',
        'sort_order' => 4,
        'deleted_at' => null,
    ]);

    Livewire::test(EditCharacteristic::class, ['record' => $characteristic->getKey()])
        ->callAction(DeleteAction::class)
        ->callAction(ForceDeleteAction::class)
        ->assertNotified();

    $this->assertDatabaseMissing('characteristics', ['id' => $characteristic->getKey()]);
});
