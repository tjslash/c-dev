<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id',
    'product_variant_id',
    'characteristic_id',
    'value_int',
    'value_decimal',
    'value_string',
    'value_bool',
    'value_option_id',
])]
class ProductCharacteristicValue extends Model
{
    protected $casts = [
        'value_int' => 'integer',
        'value_decimal' => 'decimal:4',
        'value_string' => 'string',
        'value_bool' => 'boolean',
        'value_option_id' => 'integer',
    ];

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * @return BelongsTo<Characteristic, $this>
     */
    public function characteristic(): BelongsTo
    {
        return $this->belongsTo(Characteristic::class, 'characteristic_id');
    }

    /**
     * @return BelongsTo<CharacteristicOption, $this>
     */
    public function valueOption(): BelongsTo
    {
        return $this->belongsTo(CharacteristicOption::class, 'value_option_id');
    }
}
