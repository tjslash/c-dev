<?php

namespace App\Models;

use Database\Factories\MeasureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Sluggable\Attributes\Sluggable;

#[Sluggable(from: 'title', to: 'sign')]
#[Fillable([
    'title',
    'sign',
    'sort_order',
    'is_active',
])]
class Measure extends Model
{
    /** @use HasFactory<MeasureFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return HasMany<Characteristic, $this>
     */
    public function characteristics(): HasMany
    {
        return $this->hasMany(Characteristic::class, 'measure_id');
    }
}
