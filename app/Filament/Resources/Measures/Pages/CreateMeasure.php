<?php

namespace App\Filament\Resources\Measures\Pages;

use App\Filament\Resources\Measures\MeasureResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMeasure extends CreateRecord
{
    /**
     * Configure the resource for the measure model.
     */
    protected static string $resource = MeasureResource::class;
}
