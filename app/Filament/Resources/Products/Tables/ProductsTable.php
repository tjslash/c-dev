<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Manufacturers\ManufacturerResource;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Название')
                    ->wrap()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('category.title')
                    ->label('Категория')
                    ->sortable()
                    ->searchable()
                    ->url(
                        fn ($record): ?string => $record->category
                        ? CategoryResource::getUrl('edit', ['record' => $record->category])
                        : null
                    ),
                TextColumn::make('manufacturer.title')
                    ->label('Производитель')
                    ->sortable()
                    ->searchable()
                    ->url(
                        fn ($record): ?string => $record->manufacturer
                        ? ManufacturerResource::getUrl('edit', ['record' => $record->manufacturer])
                        : null
                    ),
                ToggleColumn::make('is_active')
                    ->sortable()
                    ->label('Активна'),
                IconColumn::make('in_stock')
                    ->boolean()
                    ->sortable()
                    ->searchable()
                    ->label('В наличии'),
                TextColumn::make('slug')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Алиас'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Создано'),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Обновлено'),
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Удалено'),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->persistInSession(true)
            ->striped();
    }
}
