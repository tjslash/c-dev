<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Schemas\ProductCharacteristics;
use App\Models\Product;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    /** @var array<int|string, mixed> */
    protected array $characteristicValues = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        if (! $record instanceof Product) {
            throw new \LogicException('Товар не найден.');
        }

        $data['characteristic_values'] = ProductCharacteristics::load($record);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->characteristicValues = $data['characteristic_values'] ?? [];
        unset($data['characteristic_values']);

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();
        if (! $record instanceof Product) {
            throw new \LogicException('Товар не найден.');
        }

        ProductCharacteristics::save($record, $this->characteristicValues);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
