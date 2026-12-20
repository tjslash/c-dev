<?php

namespace App\Filament\Resources\Manufacturers\Pages;

use App\Filament\Resources\Manufacturers\ManufacturerResource;
use Filament\Resources\Pages\CreateRecord;

class CreateManufacturer extends CreateRecord
{
    /**
     * Configure the resource for creating a manufacturer.
     */
    protected static string $resource = ManufacturerResource::class;
}
