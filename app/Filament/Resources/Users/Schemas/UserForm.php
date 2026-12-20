<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Waguilar\FilamentGuardian\Facades\Guardian;
use Waguilar\FilamentGuardian\FilamentGuardianPlugin;
use Waguilar\FilamentGuardian\Schemas\PermissionsSchemaBuilder;

class UserForm
{
    /**
     * Configure the form schema for the user resource.
     */
    public static function configure(Schema $schema): Schema
    {
        $plugin = FilamentGuardianPlugin::get();

        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
                        Tab::make('Настройки')
                            ->schema([
                                TextInput::make('name')
                                    ->label('Имя')
                                    ->required()
                                    ->maxLength(255)
                                    ->disabled()
                                    ->readonly()
                                    ->columnSpanFull(),
                                TextInput::make('email')
                                    ->label('Электронная почта')
                                    ->email()
                                    ->required()
                                    ->maxLength(255)
                                    ->disabled()
                                    ->readonly()
                                    ->unique(ignoreRecord: true)
                                    ->columnSpanFull(),
                            ]),
                        Tab::make('Роли')
                            ->schema([
                                Section::make('Роли')
                                    ->schema([
                                        static::buildRolesSection($plugin),
                                    ])
                                    ->visibleOn('edit')
                                    ->columnSpanFull(),
                            ]),
                        Tab::make('Разрешения')
                            ->schema([
                                static::buildPermissionsSection($plugin)
                                    ->visibleOn('edit')
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    protected static function buildRolesSection(FilamentGuardianPlugin $plugin): CheckboxList
    {
        return CheckboxList::make('roles')
            ->label('Роли')
            ->relationship(titleAttribute: 'name')
            ->saveRelationshipsUsing(function (CheckboxList $component): void {
                $user = $component->getRecord();
                $actor = filament()->auth()->user();
                abort_unless($user instanceof User && $actor instanceof User, 403);

                $state = $component->getState();
                if (! is_array($state)) {
                    throw ValidationException::withMessages(['data.roles' => 'Некорректный список ролей.']);
                }

                $roleIds = collect($state)->unique()->values();
                $guard = filament()->getCurrentPanel()?->getAuthGuard() ?? config('auth.defaults.guard');
                $selectedRoles = Role::query()->where('guard_name', $guard)->whereKey($roleIds->all())->get();

                if ($selectedRoles->count() !== $roleIds->count()) {
                    throw ValidationException::withMessages(['data.roles' => 'Некоторые выбранные роли недействительны.']);
                }

                $existingIds = $user->roles()->where('guard_name', $guard)->pluck('roles.id');
                $existingRoles = Role::query()->whereKey($existingIds->all())->get();
                $addedRoles = $selectedRoles->whereNotIn('id', $existingRoles->modelKeys());
                $removedRoles = $existingRoles->whereNotIn('id', $selectedRoles->modelKeys());

                foreach ($addedRoles as $role) {
                    abort_if(Guardian::isSuperAdminRole($role) && ! Guardian::userIsSuperAdmin($actor), 403);
                    Gate::forUser($actor)->authorize('attach', $role);
                }

                foreach ($removedRoles as $role) {
                    abort_if(Guardian::isSuperAdminRole($role) && ! Guardian::userIsSuperAdmin($actor), 403);
                    Gate::forUser($actor)->authorize('detach', $role);
                }

                $user->roles()->detach($removedRoles->modelKeys());
                $user->assignRole($addedRoles->all());
                $user->unsetRelation('roles');
            })
            ->searchable()
            ->columns(3);
    }

    protected static function buildPermissionsSection(FilamentGuardianPlugin $plugin): Section
    {
        $section = Section::make($plugin->getPermissionsSectionLabel())
            ->icon($plugin->getPermissionsSectionIcon())
            ->compact()
            ->schema(
                PermissionsSchemaBuilder::make()
                    ->mode(PermissionsSchemaBuilder::MODE_ROLE)
                    ->build()
            );

        return $section;
    }
}
