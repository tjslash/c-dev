<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class UserResource extends Resource
{
    /**
     * Configure the model for the user resource.
     */
    protected static ?string $model = User::class;

    /**
     * Configure the navigation icon for the user resource.
     */
    protected static string|BackedEnum|null $navigationIcon = Heroicon::Users;

    /**
     * Configure the record title attribute for the user resource.
     */
    protected static ?string $recordTitleAttribute = 'name';

    /**
     * Configure the model label for the user resource.
     */
    protected static ?string $modelLabel = 'Пользователи';

    /**
     * Configure the plural model label for the user resource.
     */
    protected static ?string $pluralModelLabel = 'Пользователи';

    /**
     * The navigation group for the resource.
     */
    protected static string|UnitEnum|null $navigationGroup = 'Настройки';

    /**
     * Configure the form schema for the user resource.
     */
    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    /**
     * Configure the table for the user resource.
     */
    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    /**
     * Configure the relations for the user resource.
     */
    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    /**
     * Configure the pages for the user resource.
     */
    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
