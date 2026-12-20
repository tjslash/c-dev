<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Enums\ProductVariantStatus;
use App\Filament\Resources\Products\Schemas\VariantCharacteristics;
use App\Models\Product;
use App\Models\ProductVariant;
use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    private function getProduct(): Product
    {
        $owner = $this->getOwnerRecord();

        if (! $owner instanceof Product) {
            throw new \LogicException('Владельцем комплектации должен быть товар.');
        }

        return $owner;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->inlineLabel(true)
            ->components([
                Tabs::make('Tabs')
                    ->columnSpanFull()
                    ->persistTab()
                    ->tabs([
                        Tab::make('Основные настройки')
                            ->columns(2)
                            ->schema([
                                TextInput::make('title')
                                    ->label('Название')
                                    ->required(),
                                TextInput::make('slug')
                                    ->label('Алиас')
                                    ->nullable(),
                                TextInput::make('price')
                                    ->label('Цена')
                                    ->numeric(),
                                Select::make('currency_id')
                                    ->label('Валюта')
                                    ->relationship('currency', 'name')
                                    ->required(),
                                Select::make('status')
                                    ->label('Статус')
                                    ->options(ProductVariantStatus::class)
                                    ->rules([Rule::enum(ProductVariantStatus::class)])
                                    ->required(),
                                TextInput::make('city')
                                    ->label('Город'),
                                TextInput::make('sort_order')
                                    ->label('Сортировка')
                                    ->required()
                                    ->numeric()
                                    ->default(0),
                                Toggle::make('is_active')
                                    ->label('Активен')
                                    ->required(),
                            ]),
                        Tab::make('Характеристики')
                            ->schema([
                                Group::make()
                                    ->schema(fn (): array => VariantCharacteristics::fields(
                                        $this->getProduct()->category_id
                                    ))
                                    ->columnSpanFull(),
                                Textarea::make('ai-characteristics')
                                    ->label('AI-анализ характеристик')
                                    ->nullable()
                                    ->extraFieldWrapperAttributes(['class' => 'fi-color fi-color-info fi-sc-callout fi-callout'])
                                    ->extraAttributes(['style' => 'border: 1px solid #bfdbfe'])
                                    ->helperText('Результат будет показан как черновик. Проверьте его и нажмите «Сохранить», чтобы подтвердить характеристики.'),
                            ]),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Комплектации')
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')
                    ->label('Название')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('Алиас')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('price')
                    ->label('Цена')
                    ->suffix(fn (ProductVariant $record): ?string => $record->currency ? " {$record->currency->code}" : null)
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (ProductVariantStatus $state): string => match ($state) {
                        ProductVariantStatus::InStock => 'success',
                        ProductVariantStatus::OutOfStock => 'danger',
                        ProductVariantStatus::OnOrder => 'warning',
                    })
                    ->sortable(),
                TextColumn::make('city')
                    ->label('Город')
                    ->sortable()
                    ->searchable(),
                IconColumn::make('is_active')
                    ->label('Активен')
                    ->sortable()
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label('Порядок сортировки')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Создано')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Обновлено')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->label('Удалено')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('currency.name')
                    ->label('Валюта')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->databaseTransaction()
                    ->using(function (array $data): ProductVariant {
                        $variant = $this->getProduct()->variants()->create(
                            Arr::except($data, ['characteristic_values']),
                        );

                        VariantCharacteristics::save($variant, $data['characteristic_values'] ?? []);

                        return $variant;
                    }),
                // AssociateAction::make(),
            ])
            ->recordActions([
                EditAction::make()
                    ->databaseTransaction()
                    ->mutateRecordDataUsing(function (array $data, ProductVariant $record): array {
                        $data['characteristic_values'] = VariantCharacteristics::load($record);

                        return $data;
                    })
                    ->using(function (ProductVariant $record, array $data): ProductVariant {
                        $record->update(Arr::except($data, ['characteristic_values']));
                        VariantCharacteristics::save($record, $data['characteristic_values'] ?? []);

                        return $record;
                    }),
                // DissociateAction::make(),
                DeleteAction::make(),
                ForceDeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // DissociateBulkAction::make(),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->withoutGlobalScopes([
                    SoftDeletingScope::class,
                ]));
    }
}
