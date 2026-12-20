<?php

namespace App\Models;

use Database\Factories\CurrencyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Currency extends Model
{
    /** @use HasFactory<CurrencyFactory> */
    use HasFactory;

    protected $fillable = ['name', 'sign', 'code', 'visible'];

    public $timestamps = false;

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function productVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /**
     * @return HasMany<ExchangeRate, $this>
     */
    public function exchangeRates(): HasMany
    {
        return $this->hasMany(ExchangeRate::class);
    }

    /**
     * @return HasOne<ExchangeRate, $this>
     */
    public function latestRate(): HasOne
    {
        return $this->hasOne(ExchangeRate::class)->latestOfMany('date');
    }

    public function rateOnDate(string $date): ?ExchangeRate
    {
        $rate = $this->exchangeRates()->whereDate('date', $date)->first();

        return $rate;
    }
}
