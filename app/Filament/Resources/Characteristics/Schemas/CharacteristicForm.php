<?php

namespace App\Filament\Resources\Characteristics\Schemas;

use App\Enums\CharacteristicType;
use App\Rules\DistinctCharacteristicOptionValues;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;

class CharacteristicForm
{
    /**
     * Configure the form schema for the characteristic resource.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Название')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('slug')
                    ->label('Алиас')
                    ->nullable()
                    ->maxLength(100),
                Select::make('measure_id')
                    ->label('Единица измерения')
                    ->relationship('measure', 'title')
                    ->nullable()
                    ->rules([Rule::exists('measures', 'id')]),
                Select::make('type')
                    ->label('Тип характеристики')
                    ->options(CharacteristicType::class)
                    ->live()
                    ->default(CharacteristicType::Text->value)
                    ->required()
                    ->rules([Rule::enum(CharacteristicType::class)]),
                Repeater::make('options')
                    ->relationship('options')
                    ->label('Варианты значений')
                    ->rules([new DistinctCharacteristicOptionValues])
                    ->table([
                        TableColumn::make('Характеристика'),
                    ])
                    ->schema([
                        TextInput::make('value')
                            ->label('Значение')
                            ->required()
                            ->maxLength(255),
                    ])
                    ->defaultItems(1)
                    ->addActionLabel('Добавить вариант значения характеристики')
                    ->visible(function (Get $get): bool {
                        $type = $get('type');
                        if ($type instanceof CharacteristicType) {
                            $type = $type->value;
                        }

                        return $type === CharacteristicType::ListValue->value;
                    })
                    ->orderColumn('sort_order')
                    ->reorderable(true)
                    ->addActionAlignment(Alignment::Start)
                    ->columnSpanFull(),
                TextInput::make('sort_order')
                    ->label('Порядок сортировки')
                    ->required()
                    ->integer()
                    ->default(0),
                Toggle::make('is_active')
                    ->label('Активна')
                    ->columnSpanFull()
                    ->required(),
                Toggle::make('is_multiple')
                    ->label('Множественная')
                    ->columnSpanFull()
                    ->required(),
            ]);
    }
}
