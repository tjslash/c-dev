<?php

namespace App\Models;

use Database\Factories\CharacteristicFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Sluggable\Attributes\Sluggable;

#[Sluggable(from: 'title', to: 'slug')]
#[Fillable([
    'title',
    'slug',
    'type',
    'measure_id',
    'sort_order',
    'is_active',
    'is_multiple',
])]
class Characteristic extends Model
{
    /** @use HasFactory<CharacteristicFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return BelongsTo<Measure, $this>
     */
    public function measure(): BelongsTo
    {
        return $this->belongsTo(Measure::class, 'measure_id');
    }

    /**
     * @return HasMany<CharacteristicOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(CharacteristicOption::class);
    }

    /**
     * @return HasMany<ProductCharacteristicValue, $this>
     */
    public function productCharacteristicValues(): HasMany
    {
        return $this->hasMany(ProductCharacteristicValue::class);
    }

    /**
     * @return BelongsToMany<Category, $this, CategoryCharacteristic>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_characteristics')
            ->using(CategoryCharacteristic::class)
            ->withPivot('is_required', 'is_variant', 'is_filterable', 'is_short', 'sort_order');
    }
}
