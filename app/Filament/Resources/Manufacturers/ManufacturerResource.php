<?php

namespace App\Filament\Resources\Manufacturers;

use App\Filament\Resources\Manufacturers\Pages\CreateManufacturer;
use App\Filament\Resources\Manufacturers\Pages\EditManufacturer;
use App\Filament\Resources\Manufacturers\Pages\ListManufacturers;
use App\Filament\Resources\Manufacturers\Pages\ViewManufacturer;
use App\Filament\Resources\Manufacturers\Schemas\ManufacturerForm;
use App\Filament\Resources\Manufacturers\Tables\ManufacturersTable;
use App\Models\Manufacturer;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ManufacturerResource extends Resource
{
    /**
     * Configure the resource for the manufacturer model.
     */
    protected static ?string $model = Manufacturer::class;

    /**
     * Configure the navigation icon for the manufacturer resource.
     */
    protected static string|BackedEnum|null $navigationIcon = Heroicon::BuildingOffice;

    /**
     * Configure the record title attribute for the manufacturer resource.
     */
    protected static ?string $recordTitleAttribute = 'title';

    /**
     * Configure the singular model label for the manufacturer resource.
     */
    protected static ?string $modelLabel = 'Производителя';

    /**
     * Configure the plural model label for the manufacturer resource.
     */
    protected static ?string $pluralModelLabel = 'Производители';

    /**
     * Configure the navigation group for the manufacturer resource.
     */
    protected static string|UnitEnum|null $navigationGroup = 'Каталог';

    /**
     * Configure the form schema for the manufacturer resource.
     */
    public static function form(Schema $schema): Schema
    {
        return ManufacturerForm::configure($schema);
    }

    /**
     * Configure the table for the manufacturer resource.
     */
    public static function table(Table $table): Table
    {
        return ManufacturersTable::configure($table);
    }

    /**
     * Configure the relations for the manufacturer resource.
     */
    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    /**
     * Configure the pages for the manufacturer resource.
     */
    public static function getPages(): array
    {
        return [
            'index' => ListManufacturers::route('/'),
            'create' => CreateManufacturer::route('/create'),
            'edit' => EditManufacturer::route('/{record}/edit'),
            'view' => ViewManufacturer::route('/{record}'),
        ];
    }
}
