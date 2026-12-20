<?php

namespace App\Filament\Resources\Characteristics\Pages;

use App\Filament\Resources\Characteristics\CharacteristicResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCharacteristic extends CreateRecord
{
    /**
     * The resource that this page belongs to.
     */
    protected static string $resource = CharacteristicResource::class;
}
