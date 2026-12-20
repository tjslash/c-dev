<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateCategory extends CreateRecord
{
    /**
     * The resource that this page is associated with.
     */
    protected static string $resource = CategoryResource::class;

    /**
     * Handle the creation of a new category record within a database transaction.
     */
    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $parent = filled($data['parent_id'] ?? null)
                ? Category::query()->whereKey($data['parent_id'])->firstOrFail()
                : null;

            unset($data['parent_id']);

            $data['path'] = '';
            $data['depth'] = 0;

            /** @var Category $record */
            $record = parent::handleRecordCreation($data);
            $record->updateHierarchy($parent);

            return $record;
        });
    }
}
