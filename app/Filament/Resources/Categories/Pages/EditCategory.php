<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditCategory extends EditRecord
{
    /**
     * The resource that this page is associated with.
     */
    protected static string $resource = CategoryResource::class;

    /**
     * Get the header actions for the edit page.
     */
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * Mutate the form data before filling the form.
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['parent_id'] = Category::getParentByPath($data['path'])?->id;

        return $data;
    }

    /**
     * Handle the record update with the given data.
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $parent = filled($data['parent_id'] ?? null)
                ? Category::query()->whereKey($data['parent_id'])->firstOrFail()
                : null;

            unset($data['parent_id']);

            /** @var Category $record */
            $record->updateHierarchy($parent);
            $record->update($data);

            return $record;
        });
    }
}
