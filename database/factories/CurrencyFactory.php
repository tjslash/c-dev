<?php

namespace Database\Factories;

use App\Models\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Currency>
 */
class CurrencyFactory extends Factory
{
    protected $model = Currency::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->name(),
            'sign' => fake()->unique()->countryISOAlpha3(),
            'code' => fake()->unique()->countryCode(),
        ];
    }

    public function default(): static
    {
        return $this->state(fn () => ['name' => 'Рубль', 'sign' => 'RUB', 'code' => '₽']);
    }
}
