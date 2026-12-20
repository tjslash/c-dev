<?php

namespace App\Filament\Resources\Measures;

use App\Filament\Resources\Measures\Pages\CreateMeasure;
use App\Filament\Resources\Measures\Pages\EditMeasure;
use App\Filament\Resources\Measures\Pages\ListMeasures;
use App\Filament\Resources\Measures\Pages\ViewMeasure;
use App\Filament\Resources\Measures\Schemas\MeasureForm;
use App\Filament\Resources\Measures\Tables\MeasuresTable;
use App\Models\Measure;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MeasureResource extends Resource
{
    /**
     * Configure the resource for the measure model.
     */
    protected static ?string $model = Measure::class;

    /**
     * Configure the navigation icon for the measure resource.
     */
    protected static string|BackedEnum|null $navigationIcon = Heroicon::Scale;

    /**
     * Configure the record title attribute for the measure resource.
     */
    protected static ?string $recordTitleAttribute = 'title';

    /**
     * Configure the singular model label for the measure resource.
     */
    protected static ?string $modelLabel = 'Единицу измерения';

    /**
     * Configure the plural model label for the measure resource.
     */
    protected static ?string $pluralModelLabel = 'Единицы измерения';

    /**
     * The navigation group for the resource.
     */
    protected static string|UnitEnum|null $navigationGroup = 'Характеристики';

    /**
     * Configure the form schema for the measure resource.
     */
    public static function form(Schema $schema): Schema
    {
        return MeasureForm::configure($schema);
    }

    /**
     * Configure the table for the measure resource.
     */
    public static function table(Table $table): Table
    {
        return MeasuresTable::configure($table);
    }

    /**
     * Configure the relations for the measure resource.
     */
    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    /**
     * Configure the pages for the measure resource.
     */
    public static function getPages(): array
    {
        return [
            'index' => ListMeasures::route('/'),
            'create' => CreateMeasure::route('/create'),
            'edit' => EditMeasure::route('/{record}/edit'),
            'view' => ViewMeasure::route('/{record}'),
        ];
    }
}
