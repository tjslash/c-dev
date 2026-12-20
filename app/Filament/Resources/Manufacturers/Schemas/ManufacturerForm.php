<?php

namespace App\Filament\Resources\Manufacturers\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ManufacturerForm
{
    /**
     * Configure the form schema for the manufacturer resource.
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
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                RichEditor::make('description')
                    ->label('Описание')
                    ->nullable()
                    ->columnSpanFull(),
                FileUpload::make('logo')
                    ->label('Изображение')
                    ->disk('public')
                    ->columnSpanFull()
                    ->image()
                    ->nullable(),
                Toggle::make('is_active')
                    ->label('Активна')
                    ->required(),
            ]);
    }
}
