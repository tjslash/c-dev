<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('recreates the source roles, permissions and assignments without duplicating them', function (): void {
    $this->seed(UserSeeder::class);
    $otherUser = User::factory()->create();

    $this->seed(PermissionSeeder::class);
    $this->seed(PermissionSeeder::class);

    $resources = ['Category', 'Characteristic', 'Manufacturer', 'Measure', 'Product'];
    $allActions = ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'Restore', 'ForceDelete', 'DeleteAny', 'RestoreAny', 'ForceDeleteAny', 'Replicate', 'Reorder'];
    $roleActions = [
        'Контент-менеджер' => ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny', 'Replicate', 'Reorder'],
        'СЕО' => ['ViewAny', 'View', 'Create', 'Update', 'Replicate', 'Reorder'],
        'Экономист' => ['ViewAny', 'View'],
        'Администратор' => $allActions,
    ];

    expect(Permission::query()->count())->toBe(87)
        ->and(Role::query()->count())->toBe(5)
        ->and(Role::findByName('Super Admin', 'web')->permissions)->toHaveCount(0);

    foreach ($roleActions as $name => $actions) {
        $expected = ['View:Documentation'];
        $roleResources = $name === 'Администратор' ? [...$resources, 'User', 'Role'] : $resources;
        foreach ($roleResources as $resource) {
            foreach ($actions as $action) {
                $expected[] = "{$action}:{$resource}";
            }
        }
        if ($name === 'Экономист') {
            $expected[] = 'Update:Product';
        }
        if ($name === 'Администратор') {
            array_push($expected, 'Attach:Role', 'Detach:Role');
        }

        sort($expected);
        $actual = Role::findByName($name, 'web')->permissions->pluck('name')->sort()->values()->all();
        expect($actual)->toBe($expected);
    }

    $admin = User::query()->where('email', 'admin@email.com')->firstOrFail();
    expect($admin->getRoleNames()->all())->toBe(['Super Admin'])
        ->and($admin->getDirectPermissions())->toHaveCount(0)
        ->and($otherUser->getRoleNames())->toHaveCount(0)
        ->and($otherUser->getDirectPermissions())->toHaveCount(0);
});

it('preserves additional role permissions and user roles on subsequent runs', function (): void {
    $this->seed(UserSeeder::class);
    $this->seed(PermissionSeeder::class);
    $permission = Permission::findOrCreate('extra-permission', 'web');
    Role::findByName('СЕО', 'web')->givePermissionTo($permission);
    User::query()->where('email', 'admin@email.com')->firstOrFail()->assignRole('СЕО');

    $this->seed(PermissionSeeder::class);

    expect(Role::findByName('СЕО', 'web')->hasPermissionTo('extra-permission'))->toBeTrue()
        ->and(User::query()->where('email', 'admin@email.com')->firstOrFail()->hasRole('СЕО'))->toBeTrue();
});

it('rolls back permissions and roles when the assigned user is missing', function (): void {
    expect(fn () => $this->seed(PermissionSeeder::class))
        ->toThrow(ModelNotFoundException::class);

    expect(Role::query()->count())->toBe(0)
        ->and(Permission::query()->count())->toBe(0);
});
