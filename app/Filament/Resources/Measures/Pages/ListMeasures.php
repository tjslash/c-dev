<?php

namespace App\Filament\Resources\Measures\Pages;

use App\Filament\Resources\Measures\MeasureResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMeasures extends ListRecords
{
    /**
     * Configure the resource for the measure model.
     */
    protected static string $resource = MeasureResource::class;

    /**
     * Configure the header actions for the list measures page.
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
