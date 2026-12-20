<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'characteristic_id',
    'value',
    'sort_order',
])]
class CharacteristicOption extends Model
{
    use SoftDeletes;

    public $timestamps = false;

    /**
     * @return BelongsTo<Characteristic, $this>
     */
    public function characteristic(): BelongsTo
    {
        return $this->belongsTo(Characteristic::class);
    }

    /**
     * @return HasMany<ProductCharacteristicValue, $this>
     */
    public function productCharacteristicValues(): HasMany
    {
        return $this->hasMany(ProductCharacteristicValue::class, 'value_option_id');
    }
}
