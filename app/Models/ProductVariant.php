<?php

namespace App\Models;

use App\Enums\ProductVariantStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Sluggable\Attributes\Sluggable;

#[Fillable([
    'product_id',
    'title',
    'slug',
    'price',
    'currency_id',
    'status',
    'city',
    'is_active',
    'sort_order',
])]
#[Sluggable(from: 'title', to: 'slug')]
class ProductVariant extends Model
{
    use SoftDeletes;

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'status' => ProductVariantStatus::class,
    ];

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * @return BelongsTo<Currency, $this>
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /**
     * @return HasMany<ProductCharacteristicValue, $this>
     */
    public function characteristicValues(): HasMany
    {
        return $this->hasMany(ProductCharacteristicValue::class);
    }
}
