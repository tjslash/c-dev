<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class DistinctCharacteristicOptionValues implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            return;
        }

        $values = collect($value)
            ->pluck('value')
            ->filter(static fn (mixed $optionValue): bool => is_string($optionValue) && $optionValue !== '');

        if ($values->duplicates()->isNotEmpty()) {
            $fail('Значения вариантов должны быть уникальными.');
        }
    }
}
