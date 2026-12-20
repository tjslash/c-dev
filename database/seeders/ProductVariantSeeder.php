<?php

namespace Database\Seeders;

use App\Enums\ProductVariantStatus;
use App\Traits\Seeder\ReadCsvTrait;
use DateTimeInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ProductVariantSeeder extends Seeder
{
    use ReadCsvTrait;

    public function run(): void
    {
        $path = database_path('seeders/data/product_variants.csv');

        if (! is_file($path)) {
            throw new RuntimeException("CSV не найден: {$path}");
        }

        $productIds = array_fill_keys(DB::table('products')->pluck('id')->all(), true);
        $currencyIds = array_fill_keys(DB::table('currencies')->pluck('id')->all(), true);
        if (! isset($currencyIds[1])) {
            throw new RuntimeException('Для импорта комплектаций отсутствует валюта по умолчанию с id=1.');
        }

        $timestamp = now();
        $records = [];
        $skippedProducts = 0;
        $fallbackCurrencies = 0;
        $invalidPrices = 0;

        foreach ($this->iterateCsv($path) as $row) {
            $id = (int) $row['id'];
            $productId = (int) ($row['product_id'] ?? 0);

            if (! isset($productIds[$productId])) {
                $skippedProducts++;

                continue;
            }

            $currencyId = (int) ($row['currency_id'] ?? 0);
            if (! isset($currencyIds[$currencyId])) {
                $currencyId = 1;
                $fallbackCurrencies++;
            }

            $price = $this->price($row['price'] ?? null);
            if ($price === false) {
                $price = null;
                $invalidPrices++;
            }

            $isInStock = (int) ($row['is_stock'] ?? 0) === 1;
            $deliveryDays = trim((string) ($row['countday'] ?? ''));
            $status = $isInStock
                ? ProductVariantStatus::InStock
                : (is_numeric($deliveryDays) && (int) $deliveryDays > 0
                    ? ProductVariantStatus::OnOrder
                    : ProductVariantStatus::OutOfStock);

            $records[] = [
                'id' => $id,
                'product_id' => $productId,
                'title' => "Комплектация №{$id}",
                'slug' => substr(Str::slug("Комплектация №{$id}"), 0, 255),
                'price' => $price,
                'currency_id' => $currencyId,
                'status' => $status->value,
                'city' => null,
                'is_active' => true,
                'sort_order' => $id,
                'created_at' => $this->sourceTimestamp($row['created'] ?? null, $timestamp),
                'updated_at' => $timestamp,
                'deleted_at' => null,
            ];
        }

        DB::transaction(function () use ($records): void {
            foreach (array_chunk($records, 500) as $recordChunk) {
                DB::table('product_variants')->upsert(
                    $recordChunk,
                    ['id'],
                    [
                        'product_id',
                        'title',
                        'slug',
                        'price',
                        'currency_id',
                        'status',
                        'city',
                        'is_active',
                        'sort_order',
                        'updated_at',
                        'deleted_at',
                    ],
                );
            }
        });

        $this->command?->info('Импортировано комплектаций: '.count($records));
        if ($skippedProducts > 0) {
            $this->command?->warn("Пропущено комплектаций без импортируемого товара: {$skippedProducts}");
        }
        if ($fallbackCurrencies > 0) {
            $this->command?->warn("Комплектаций с неизвестной валютой переведено в валюту с id=1: {$fallbackCurrencies}");
        }
        if ($invalidPrices > 0) {
            $this->command?->warn("Комплектаций с некорректной ценой сохранено без цены: {$invalidPrices}");
        }
    }

    private function price(?string $value): string|false|null
    {
        $price = preg_replace('/\s+/u', '', trim((string) $value)) ?? '';
        if ($price === '') {
            return null;
        }

        $price = str_replace(',', '.', $price);
        if (! is_numeric($price)) {
            return false;
        }

        return number_format((float) $price, 2, '.', '');
    }

    private function sourceTimestamp(?string $value, DateTimeInterface $fallback): string
    {
        $date = trim((string) $value);
        if ($date === '' || str_starts_with($date, '0000-00-00')) {
            return $fallback->format('Y-m-d H:i:s');
        }

        return Carbon::parse($date)->toDateTimeString();
    }
}
