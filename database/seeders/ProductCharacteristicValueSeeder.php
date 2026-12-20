<?php

namespace Database\Seeders;

use App\Traits\Seeder\ReadCsvTrait;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductCharacteristicValueSeeder extends Seeder
{
    use ReadCsvTrait;

    /**
     * @var array<string, string>
     */
    private const array BOOLEAN_VALUES = [
        'да' => '1',
        'есть' => '1',
        'true' => '1',
        'yes' => '1',
        'нет' => '0',
        'отсутствует' => '0',
        'false' => '0',
        'no' => '0',
    ];

    public function run(): void
    {
        $path = database_path('seeders/data/product_characteristic_values.csv');

        if (! is_file($path)) {
            throw new RuntimeException("CSV не найден: {$path}");
        }

        $characteristicTypes = DB::table('characteristics')->pluck('type', 'id')->all();
        $productIds = array_fill_keys(DB::table('products')->pluck('id')->all(), true);
        $optionIds = [];
        foreach (DB::table('characteristic_options')->get(['id', 'characteristic_id', 'value']) as $option) {
            $optionIds[(int) $option->characteristic_id][mb_strtolower(trim($option->value))] = (int) $option->id;
        }

        $timestamp = now();
        $records = [];
        $importedCount = 0;
        $emptyValues = 0;
        $invalidReferences = 0;
        $lastListValueKey = null;

        foreach ($this->iterateCsv($path) as $row) {
            $value = trim((string) ($row['value'] ?? ''));
            if ($value === '') {
                $emptyValues++;

                continue;
            }

            $id = (int) $row['id'];
            $productId = (int) ($row['product_id'] ?? 0);
            $characteristicId = (int) ($row['attribute_id'] ?? 0);
            $type = $characteristicTypes[$characteristicId] ?? null;

            if (! isset($productIds[$productId]) || $type === null) {
                $invalidReferences++;
                $lastListValueKey = null;

                continue;
            }

            $record = [
                'id' => $id,
                'product_id' => $productId,
                'product_variant_id' => null,
                'characteristic_id' => $characteristicId,
                'value_int' => null,
                'value_decimal' => null,
                'value_string' => null,
                'value_bool' => null,
                'value_option_id' => null,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
            $normalizedValue = mb_strtolower($value);

            if ($type === 'list') {
                $optionId = $optionIds[$characteristicId][$normalizedValue] ?? null;
                if ($optionId === null) {
                    $this->command?->warn("Не найден вариант характеристики {$characteristicId}: {$value}");

                    continue;
                }

                $listValueKey = "{$productId}:{$characteristicId}:{$optionId}";
                if ($listValueKey === $lastListValueKey) {
                    continue;
                }
                $lastListValueKey = $listValueKey;
                $record['value_option_id'] = $optionId;
            } else {
                $lastListValueKey = null;

                match ($type) {
                    'int' => $record['value_int'] = $this->integerValue($value, $id),
                    'decimal' => $record['value_decimal'] = $this->decimalValue($value, $id),
                    'bool' => $record['value_bool'] = $this->booleanValue($normalizedValue, $id),
                    'string' => $record['value_string'] = mb_substr($value, 0, 500),
                    default => $this->command?->warn("Неизвестный тип характеристики {$type} для значения {$id}"),
                };
            }

            $records[] = $record;
            $importedCount++;

            if (count($records) >= 500) {
                $this->upsert($records);
                $records = [];
            }
        }

        if ($records !== []) {
            $this->upsert($records);
        }

        $this->command?->info("Импортировано значений характеристик: {$importedCount}");
        if ($emptyValues > 0) {
            $this->command?->warn("Пропущено пустых значений характеристик: {$emptyValues}");
        }
        if ($invalidReferences > 0) {
            $this->command?->warn("Пропущено значений с отсутствующим товаром или характеристикой: {$invalidReferences}");
        }
    }

    /**
     * @param  list<array<string, mixed>>  $records
     */
    private function upsert(array $records): void
    {
        DB::table('product_characteristic_values')->upsert(
            $records,
            ['id'],
            [
                'product_id',
                'product_variant_id',
                'characteristic_id',
                'value_int',
                'value_decimal',
                'value_string',
                'value_bool',
                'value_option_id',
                'updated_at',
            ],
        );
    }

    private function integerValue(string $value, int $rowId): int
    {
        $normalized = str_replace(',', '.', preg_replace('/\s+/u', '', $value) ?? '');
        if (preg_match('/^-?\d+$/', $normalized) !== 1) {
            throw new RuntimeException("Значение {$rowId} не является целым числом: {$value}");
        }

        $integer = filter_var($normalized, FILTER_VALIDATE_INT);
        if ($integer === false) {
            throw new RuntimeException("Целое значение {$rowId} превышает допустимый диапазон.");
        }

        return $integer;
    }

    private function decimalValue(string $value, int $rowId): string
    {
        $normalized = str_replace(',', '.', preg_replace('/\s+/u', '', $value) ?? '');
        if (! is_numeric($normalized)) {
            throw new RuntimeException("Значение {$rowId} не является числом: {$value}");
        }

        $integerPart = explode('.', ltrim($normalized, '-'))[0];
        if (strlen($integerPart) > 14) {
            throw new RuntimeException("Десятичное значение {$rowId} превышает допустимый диапазон.");
        }

        return number_format((float) $normalized, 4, '.', '');
    }

    private function booleanValue(string $value, int $rowId): bool
    {
        if (! isset(self::BOOLEAN_VALUES[$value])) {
            throw new RuntimeException("Значение {$rowId} не является логическим: {$value}");
        }

        return self::BOOLEAN_VALUES[$value] === '1';
    }
}
