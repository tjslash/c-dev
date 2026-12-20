<?php

use App\Filament\Resources\Measures\Pages\CreateMeasure;
use App\Filament\Resources\Measures\Pages\EditMeasure;
use App\Filament\Resources\Measures\Pages\ListMeasures;
use App\Models\Measure;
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

it('rejects duplicate measure names and signs', function (): void {
    Measure::query()->create([
        'title' => 'Meter',
        'sign' => 'm',
    ]);

    Livewire::test(CreateMeasure::class)
        ->fillForm([
            'title' => 'Meter',
            'sign' => 'm',
        ])
        ->call('create')
        ->assertHasFormErrors([
            'title' => 'unique',
            'sign' => 'unique',
        ])
        ->assertNotNotified();

    $this->assertDatabaseCount('measures', 1);
});

it('rejects measure names and signs longer than their database columns', function (): void {
    Livewire::test(CreateMeasure::class)
        ->fillForm([
            'title' => str_repeat('a', 51),
            'sign' => str_repeat('a', 31),
        ])
        ->call('create')
        ->assertHasFormErrors([
            'title' => 'max',
            'sign' => 'max',
        ])
        ->assertNotNotified();

    $this->assertDatabaseCount('measures', 0);
});

it('creates and searches measures', function (): void {
    Livewire::test(CreateMeasure::class)
        ->fillForm([
            'title' => 'Meter',
            'sign' => 'm',
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $measure = Measure::query()->where('title', 'Meter')->firstOrFail();

    $this->assertDatabaseHas('measures', [
        'id' => $measure->getKey(),
        'title' => 'Meter',
        'sign' => 'm',
    ]);

    Livewire::test(ListMeasures::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$measure])
        ->searchTable('Meter')
        ->assertCanSeeTableRecords([$measure]);
});

it('updates and soft deletes a measure', function (): void {
    $measure = Measure::query()->create([
        'title' => 'Old unit',
        'sign' => 'old',
    ]);

    $editMeasure = Livewire::test(EditMeasure::class, ['record' => $measure->getKey()])
        ->fillForm([
            'title' => 'New unit',
            'sign' => 'new',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('measures', [
        'id' => $measure->getKey(),
        'title' => 'New unit',
        'sign' => 'new',
    ]);

    $editMeasure->callAction(DeleteAction::class)
        ->assertNotified();

    $this->assertSoftDeleted($measure);
});
