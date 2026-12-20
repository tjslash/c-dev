<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;

class CategoryForm
{
    /**
     * Configure the category form schema.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
                        Tab::make('Основные настройки')
                            ->schema([
                                TextInput::make('title')
                                    ->label('Название')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true),
                                TextInput::make('slug')
                                    ->label('Алиас')
                                    ->nullable()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true),
                                Select::make('parent_id')
                                    ->label('Родительская категория')
                                    ->options(Category::query()->pluck('title', 'id'))
                                    ->searchable()
                                    ->nullable()
                                    ->rules([Rule::exists('categories', 'id')])
                                    ->columnSpanFull(),
                                RichEditor::make('description')
                                    ->label('Описание')
                                    ->nullable()
                                    ->columnSpanFull(),
                                FileUpload::make('image')
                                    ->label('Изображение')
                                    ->disk('public')
                                    ->columnSpanFull()
                                    ->image()
                                    ->nullable(),
                                TextInput::make('sort_order')
                                    ->label('Порядок сортировки')
                                    ->required()
                                    ->integer()
                                    ->default(0),
                                Toggle::make('is_active')
                                    ->label('Активна')
                                    ->columnSpanFull()
                                    ->required(),
                            ]),
                        Tab::make('Характеристики')
                            ->schema([
                                Repeater::make('categoryCharacteristics')
                                    ->relationship()
                                    ->defaultItems(0)
                                    ->label('Характеристики категорий')
                                    ->table([
                                        TableColumn::make('Характеристика'),
                                        TableColumn::make('Обязательная'),
                                        TableColumn::make('Показывать в комплектациях'),
                                        TableColumn::make('Показывать в фильтрах'),
                                        TableColumn::make('Показывать в списке'),
                                    ])
                                    ->schema([
                                        Select::make('characteristic_id')
                                            ->label('Характеристика')
                                            ->relationship('characteristic', 'title')
                                            ->searchable()
                                            ->hiddenLabel(true)
                                            ->preload()
                                            ->required()
                                            ->rules([Rule::exists('characteristics', 'id')]),
                                        Toggle::make('is_required')
                                            ->label('Обязательная'),
                                        Toggle::make('is_variant')
                                            ->label('Показывать в комплектациях'),
                                        Toggle::make('is_filterable')
                                            ->label('Показывать в фильтрах'),
                                        Toggle::make('is_short')
                                            ->label('Показывать в списке'),
                                    ])
                                    ->addActionLabel('Добавить характеристику в категорию')
                                    ->orderColumn('sort_order')
                                    ->reorderable(true)
                                    ->addActionAlignment(Alignment::Start)
                                    ->compact(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
