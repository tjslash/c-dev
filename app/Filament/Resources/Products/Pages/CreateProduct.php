<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Schemas\ProductCharacteristics;
use App\Models\Product;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    /** @var array<int|string, mixed> */
    protected array $characteristicValues = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->characteristicValues = $data['characteristic_values'] ?? [];
        unset($data['characteristic_values']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $record = $this->getRecord();
        if (! $record instanceof Product) {
            throw new \LogicException('Товар не найден.');
        }

        ProductCharacteristics::save($record, $this->characteristicValues);
    }
}
