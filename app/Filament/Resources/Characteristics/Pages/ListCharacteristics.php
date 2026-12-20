<?php

namespace App\Filament\Resources\Characteristics\Pages;

use App\Filament\Resources\Characteristics\CharacteristicResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCharacteristics extends ListRecords
{
    /**
     * The resource that this page belongs to.
     */
    protected static string $resource = CharacteristicResource::class;

    /**
     * Get the header actions for the list page.
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
