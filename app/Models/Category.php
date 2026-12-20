<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Sluggable\Attributes\Sluggable;

#[Sluggable(from: 'title', to: 'slug')]
#[Fillable([
    'title',
    'slug',
    'path',
    'depth',
    'description',
    'sort_order',
    'is_active',
])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return BelongsToMany<Characteristic, $this, CategoryCharacteristic>
     */
    public function characteristics(): BelongsToMany
    {
        return $this->belongsToMany(Characteristic::class, 'category_characteristics')
            ->using(CategoryCharacteristic::class)
            ->withPivot('is_required', 'is_variant', 'is_filterable', 'is_short', 'sort_order');
    }

    /**
     * @return HasMany<CategoryCharacteristic, $this>
     */
    public function categoryCharacteristics(): HasMany
    {
        return $this->hasMany(CategoryCharacteristic::class);
    }

    /**
     * Get the parent category from the given path.
     */
    public static function getParentByPath(string $path): ?Category
    {
        $categoryIds = Str::of($path)->explode('/')
            ->filter()
            ->values();

        if ($categoryIds->count() < 2) {
            return null;
        }

        return self::query()->find($categoryIds[$categoryIds->count() - 2]);
    }

    /**
     * Update the category's hierarchy based on the given parent category.
     */
    public function updateHierarchy(?Category $parent): void
    {
        $oldPath = $this->path;

        if ($parent !== null && ($parent->is($this) || ($oldPath !== '' && str_starts_with($parent->path, $oldPath)))) {
            throw ValidationException::withMessages([
                'data.parent_id' => 'Категория не может быть родителем самой себя или своего потомка.',
            ]);
        }

        $newPath = ($parent === null ? '' : $parent->path).$this->getKey().'/';
        $descendants = $oldPath === ''
            ? collect()
            : self::withTrashed()->where('path', 'like', $oldPath.'%')
                ->whereKeyNot($this->getKey())
                ->get();

        $paths = $descendants->mapWithKeys(fn (Category $descendant): array => [
            $descendant->getKey() => $newPath.substr($descendant->path, strlen($oldPath)),
        ]);

        foreach ([$newPath, ...$paths->values()->all()] as $path) {
            if (strlen($path) > 500 || substr_count($path, '/') - 1 > 255) {
                throw ValidationException::withMessages([
                    'data.parent_id' => 'Превышена допустимая длина пути или глубина категории.',
                ]);
            }
        }

        $this->update([
            'path' => $newPath,
            'depth' => substr_count($newPath, '/') - 1,
        ]);

        foreach ($descendants as $descendant) {
            $path = $paths[$descendant->getKey()];
            $descendant->update([
                'path' => $path,
                'depth' => substr_count($path, '/') - 1,
            ]);
        }
    }
}
