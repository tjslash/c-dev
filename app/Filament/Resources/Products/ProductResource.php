<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Filament\Resources\Products\Schemas\ProductForm;
use App\Filament\Resources\Products\Tables\ProductsTable;
use App\Models\Product;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class ProductResource extends Resource
{
    /**
     * Configure the resource for the product model.
     */
    protected static ?string $model = Product::class;

    /**
     * Configure the navigation icon for the product resource.
     */
    protected static string|BackedEnum|null $navigationIcon = Heroicon::Truck;

    /**
     * Configure the record title attribute for the product resource.
     */
    protected static ?string $recordTitleAttribute = 'title';

    /**
     * Configure the singular model label for the product resource.
     */
    protected static ?string $modelLabel = 'Товар';

    /**
     * Configure the plural model label for the product resource.
     */
    protected static ?string $pluralModelLabel = 'Товары';

    /**
     * The navigation group for the resource.
     */
    protected static string|UnitEnum|null $navigationGroup = 'Каталог';

    public static function form(Schema $schema): Schema
    {
        return ProductForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
            'view' => ViewProduct::route('/{record}'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
