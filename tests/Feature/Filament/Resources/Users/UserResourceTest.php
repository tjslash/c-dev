<?php

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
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

it('disables SSO-managed identity fields when editing a user', function (): void {
    $user = User::factory()->create();

    Livewire::test(EditUser::class, ['record' => $user->getKey()])
        ->assertFormFieldDisabled('name')
        ->assertFormFieldDisabled('email');
});

it('lists and searches users', function (): void {
    $user = User::factory()->create(['name' => 'Taylor Reed', 'email' => 'taylor@example.test']);

    Livewire::test(ListUsers::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$user])
        ->searchTable('Taylor Reed')
        ->assertCanSeeTableRecords([$user]);
});

it('does not alter SSO-managed fields when submitted and deletes a user', function (): void {
    $user = User::factory()->create([
        'name' => 'Morgan Lane',
        'email' => 'morgan@example.test',
    ]);

    $editUser = Livewire::test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm([
            'name' => 'Morgan Lane Updated',
            'email' => 'morgan.updated@example.test',
            'password' => 'updated-password',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $this->assertDatabaseHas('users', [
        'id' => $user->getKey(),
        'name' => 'Morgan Lane',
        'email' => 'morgan@example.test',
    ]);

    $editUser->callAction(DeleteAction::class)
        ->assertNotified()
        ->assertRedirect();

    $this->assertDatabaseMissing('users', ['id' => $user->getKey()]);
});

it('keeps the existing password when an edit leaves the password empty', function (): void {
    $user = User::factory()->create([
        'password' => 'existing-password',
    ]);
    $existingPassword = $user->password;

    Livewire::test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm([
            'name' => $user->name,
            'email' => $user->email,
            'password' => '',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect($user->fresh()->password)->toBe($existingPassword);
});

it('syncs selected roles when editing a user', function (): void {
    $user = User::factory()->create();
    $previousRole = Role::create(['name' => 'previous-role', 'guard_name' => 'web']);
    $editorRole = Role::create(['name' => 'editor', 'guard_name' => 'web']);
    $reviewerRole = Role::create(['name' => 'reviewer', 'guard_name' => 'web']);

    $user->assignRole($previousRole);

    Livewire::test(EditUser::class, ['record' => $user->getKey()])
        ->fillForm([
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'password',
            'roles' => [$editorRole->getKey(), $reviewerRole->getKey()],
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $updatedUser = $user->fresh();

    expect($updatedUser->getRoleNames()->all())
        ->toEqualCanonicalizing(['editor', 'reviewer']);
});
