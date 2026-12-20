<?php

namespace App\Filament\Resources\Measures\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MeasureForm
{
    /**
     * Configure the form schema for the measure model.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Название')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),
                TextInput::make('sign')
                    ->label('Обозначение')
                    ->nullable()
                    ->maxLength(30)
                    ->unique(ignoreRecord: true),
            ]);
    }
}
