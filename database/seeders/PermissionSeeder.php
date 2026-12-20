<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function (): void {
            $actions = [
                'ViewAny', 'View', 'Create', 'Update', 'Delete', 'Restore',
                'ForceDelete', 'DeleteAny', 'RestoreAny', 'ForceDeleteAny', 'Replicate', 'Reorder',
            ];
            $catalogResources = ['Category', 'Characteristic', 'Manufacturer', 'Measure', 'Product'];
            $resources = [...$catalogResources, 'User', 'Role'];
            $permissions = [];

            foreach ($resources as $resource) {
                foreach ($actions as $action) {
                    $name = "{$action}:{$resource}";
                    $permissions[$name] = Permission::findOrCreate($name, 'web');
                }
            }

            foreach (['Attach:Role', 'Detach:Role', 'View:Documentation'] as $name) {
                $permissions[$name] = Permission::findOrCreate($name, 'web');
            }

            $roles = [
                'Super Admin' => [],
                'Контент-менеджер' => ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny', 'Replicate', 'Reorder'],
                'СЕО' => ['ViewAny', 'View', 'Create', 'Update', 'Replicate', 'Reorder'],
                'Экономист' => ['ViewAny', 'View'],
            ];

            foreach ($roles as $name => $roleActions) {
                $role = Role::findOrCreate($name, 'web');
                $rolePermissions = [];

                foreach ($catalogResources as $resource) {
                    foreach ($roleActions as $action) {
                        $permissionName = "{$action}:{$resource}";
                        $rolePermissions[] = $permissions[$permissionName]
                            ?? throw new LogicException("Permission {$permissionName} was not created.");
                    }
                }

                if ($name !== 'Super Admin') {
                    $rolePermissions[] = $permissions['View:Documentation'];
                }

                if ($name === 'Экономист') {
                    $rolePermissions[] = $permissions['Update:Product']
                        ?? throw new LogicException('Permission Update:Product was not created.');
                }

                $role->givePermissionTo($rolePermissions);
            }

            Role::findOrCreate('Администратор', 'web')->givePermissionTo(array_values($permissions));

            User::query()->where('email', 'admin@email.com')->firstOrFail()->assignRole('Super Admin');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
