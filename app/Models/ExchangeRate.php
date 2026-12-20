<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExchangeRate extends Model
{
    protected $fillable = ['currency_id', 'rate', 'date'];

    protected $casts = ['rate' => 'decimal:4', 'date' => 'date'];

    /**
     * @return BelongsTo<Currency, $this>
     */
    public function currency(): BelongsTo
    {
        /** @var BelongsTo<Currency, $this> $relation */
        $relation = $this->belongsTo(Currency::class);

        return $relation;
    }
}
