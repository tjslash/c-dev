<?php

namespace Tests\Feature;

use App\Models\Currency;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_instances(): void
    {
        $cny_data = ['name' => 'Юань', 'sign' => 'CNY', 'code' => '¥'];
        $usd = Currency::factory()->default()->create();
        $rub = Currency::factory()->create($cny_data);
        $randonCurrencies = Currency::factory()->count(4)->create();
        $inMemoryCurrencies = Currency::factory()->make($cny_data);

        $this->assertDatabaseCount('currencies', 6);
        $this->assertDatabaseHas('currencies', ['name' => 'Рубль', 'sign' => 'RUB', 'code' => '₽']);
    }
}
