<?php

namespace App\Filament\Resources\Measures\Pages;

use App\Filament\Resources\Measures\MeasureResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMeasure extends EditRecord
{
    /**
     * Configure the resource for the measure model.
     */
    protected static string $resource = MeasureResource::class;

    /**
     * Configure the header actions for the edit measure page.
     */
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
