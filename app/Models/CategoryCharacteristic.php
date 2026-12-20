<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[Table(name: 'category_characteristics', incrementing: true, timestamps: false)]
#[Fillable([
    'category_id',
    'characteristic_id',
    'is_required',
    'is_variant',
    'is_filterable',
    'is_short',
    'sort_order',
])]
class CategoryCharacteristic extends Pivot
{
    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Characteristic, $this>
     */
    public function characteristic(): BelongsTo
    {
        return $this->belongsTo(Characteristic::class);
    }
}
