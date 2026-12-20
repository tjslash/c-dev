<?php

namespace App\Filament\Resources\Measures\Pages;

use App\Filament\Resources\Measures\MeasureResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMeasure extends ViewRecord
{
    protected static string $resource = MeasureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
