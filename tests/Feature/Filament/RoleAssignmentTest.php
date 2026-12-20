<?php

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Waguilar\FilamentGuardian\Resources\Roles\Pages\EditRole;

it('allows only super admins to add or remove the super admin role', function (bool $alreadyAssigned, bool $actorIsSuperAdmin, bool $allowed): void {
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
    $superAdmin = Role::findOrCreate('Super Admin', 'web');
    $administrator = Role::findOrCreate('Администратор', 'web');
    foreach (['ViewAny:User', 'Update:User', 'Attach:Role', 'Detach:Role'] as $name) {
        $administrator->givePermissionTo(Permission::findOrCreate($name, 'web'));
    }

    $actor = User::factory()->create();
    $actor->assignRole($actorIsSuperAdmin ? $superAdmin : $administrator);
    $target = User::factory()->create();
    if ($alreadyAssigned) {
        $target->assignRole($superAdmin);
    }
    $this->actingAs($actor);

    $test = Livewire::test(EditUser::class, ['record' => $target->getKey()])
        ->fillForm(['roles' => $alreadyAssigned ? [] : [$superAdmin->getKey()]])
        ->call('save');

    if ($allowed) {
        $test->assertHasNoErrors();
    } else {
        $test->assertForbidden();
    }

    expect($target->fresh()->hasRole('Super Admin'))->toBe($allowed ? ! $alreadyAssigned : $alreadyAssigned);
})->with([
    'administrator cannot add' => [false, false, false],
    'administrator cannot remove' => [true, false, false],
    'super admin can add' => [false, true, true],
    'super admin can remove' => [true, true, true],
]);

it('requires role attachment permission when changing ordinary roles', function (): void {
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
    $actorRole = Role::findOrCreate('User editor', 'web');
    foreach (['ViewAny:User', 'Update:User'] as $name) {
        $actorRole->givePermissionTo(Permission::findOrCreate($name, 'web'));
    }
    $role = Role::findOrCreate('Other role', 'web');
    $actor = User::factory()->create()->assignRole($actorRole);
    $target = User::factory()->create();
    $this->actingAs($actor);

    Livewire::test(EditUser::class, ['record' => $target->getKey()])
        ->fillForm(['roles' => [$role->getKey()]])
        ->call('save')
        ->assertForbidden();

    expect($target->fresh()->hasRole('Other role'))->toBeFalse();
});

it('prevents assigning a role with permissions the actor does not hold', function (): void {
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
    $actorRole = Role::findOrCreate('Role manager', 'web');
    foreach (['ViewAny:User', 'Update:User', 'Attach:Role'] as $name) {
        $actorRole->givePermissionTo(Permission::findOrCreate($name, 'web'));
    }
    $role = Role::findOrCreate('Privileged role', 'web');
    $role->givePermissionTo(Permission::findOrCreate('Delete:Product', 'web'));
    $actor = User::factory()->create()->assignRole($actorRole);
    $target = User::factory()->create();
    $this->actingAs($actor);

    Livewire::test(EditUser::class, ['record' => $target->getKey()])
        ->fillForm(['roles' => [$role->getKey()]])
        ->call('save')
        ->assertForbidden();

    expect($target->fresh()->hasRole('Privileged role'))->toBeFalse();
});

it('does not delete super admin users when an administrator bulk deletes users', function (): void {
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
    $superAdminRole = Role::findOrCreate('Super Admin', 'web');
    $administrator = Role::findOrCreate('Администратор', 'web');
    foreach (['ViewAny:User', 'Delete:User', 'DeleteAny:User'] as $name) {
        $administrator->givePermissionTo(Permission::findOrCreate($name, 'web'));
    }
    $actor = User::factory()->create()->assignRole($administrator);
    $protected = User::factory()->create()->assignRole($superAdminRole);
    $other = User::factory()->create();
    $this->actingAs($actor);

    Livewire::test(ListUsers::class)
        ->selectTableRecords([$protected, $other])
        ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

    $this->assertModelExists($protected);
    $this->assertModelMissing($other);
});

it('does not grant a role permissions its editor does not possess', function (): void {
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
    $actorRole = Role::findOrCreate('Role editor', 'web');
    foreach (['ViewAny:Role', 'Update:Role', 'ViewAny:Product'] as $name) {
        $actorRole->givePermissionTo(Permission::findOrCreate($name, 'web'));
    }
    Permission::findOrCreate('Update:Product', 'web');
    $role = Role::findOrCreate('Limited role', 'web');
    $actor = User::factory()->create()->assignRole($actorRole);
    $this->actingAs($actor);

    Livewire::test(EditRole::class, ['record' => $role->getKey()])
        ->set('data.resource_product_permissions', ['Update:Product'])
        ->call('save')
        ->assertNotified();

    expect($role->fresh()->hasPermissionTo('Update:Product'))->toBeFalse();
});
