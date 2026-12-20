<?php

namespace App\Filament\Resources\Characteristics;

use App\Filament\Resources\Characteristics\Pages\CreateCharacteristic;
use App\Filament\Resources\Characteristics\Pages\EditCharacteristic;
use App\Filament\Resources\Characteristics\Pages\ListCharacteristics;
use App\Filament\Resources\Characteristics\Pages\ViewCharacteristic;
use App\Filament\Resources\Characteristics\Schemas\CharacteristicForm;
use App\Filament\Resources\Characteristics\Tables\CharacteristicsTable;
use App\Models\Characteristic;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class CharacteristicResource extends Resource
{
    /**
     * The model that this resource corresponds to.
     */
    protected static ?string $model = Characteristic::class;

    /**
     * The icon for the navigation menu.
     */
    protected static string|BackedEnum|null $navigationIcon = Heroicon::AdjustmentsHorizontal;

    /**
     * The attribute used as the record title.
     */
    protected static ?string $recordTitleAttribute = 'title';

    /**
     * The singular label for the model.
     */
    protected static ?string $modelLabel = 'Характеристику';

    /**
     * The plural label for the model.
     */
    protected static ?string $pluralModelLabel = 'Характеристики';

    /**
     * Configure the form schema for the characteristic resource.
     */
    public static function form(Schema $schema): Schema
    {
        return CharacteristicForm::configure($schema);
    }

    /**
     * Configure the table for the characteristic resource.
     */
    public static function table(Table $table): Table
    {
        return CharacteristicsTable::configure($table);
    }

    /**
     * The navigation group for the resource.
     */
    protected static string|UnitEnum|null $navigationGroup = 'Характеристики';

    /**
     * Get the relations for the characteristic resource.
     */
    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    /**
     * Get the pages for the characteristic resource.
     */
    public static function getPages(): array
    {
        return [
            'index' => ListCharacteristics::route('/'),
            'create' => CreateCharacteristic::route('/create'),
            'edit' => EditCharacteristic::route('/{record}/edit'),
            'view' => ViewCharacteristic::route('/{record}'),
        ];
    }

    /**
     * Get the Eloquent query used for route model binding.
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
