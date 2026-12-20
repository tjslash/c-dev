<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Categories\Pages\ViewCategory;
use App\Filament\Resources\Categories\Schemas\CategoryForm;
use App\Filament\Resources\Categories\Tables\CategoriesTable;
use App\Models\Category;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class CategoryResource extends Resource
{
    /**
     * The model that this resource corresponds to.
     */
    protected static ?string $model = Category::class;

    /**
     * The icon used for this resource in the navigation.
     */
    protected static string|BackedEnum|null $navigationIcon = Heroicon::RectangleStack;

    /**
     * The attribute used as the title for each record.
     */
    protected static ?string $recordTitleAttribute = 'title';

    /**
     * The singular label for the model.
     */
    protected static ?string $modelLabel = 'Категорию';

    /**
     * The plural label for the model.
     */
    protected static ?string $pluralModelLabel = 'Категории';

    /**
     * The navigation group for the resource.
     */
    protected static string|UnitEnum|null $navigationGroup = 'Каталог';

    /**
     * Configure the form schema for the resource.
     */
    public static function form(Schema $schema): Schema
    {
        return CategoryForm::configure($schema);
    }

    /**
     * Configure the table schema for the resource.
     */
    public static function table(Table $table): Table
    {
        return CategoriesTable::configure($table);
    }

    /**
     * Get the relations for the resource.
     */
    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    /**
     * Get the pages for the resource.
     */
    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
            'view' => ViewCategory::route('/{record}'),
        ];
    }
}
