<?php

namespace Database\Seeders;

use App\Traits\Seeder\ReadCsvTrait;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CharacteristicSeeder extends Seeder
{
    use ReadCsvTrait;

    private const int LIST_OPTION_LIMIT = 50;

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
        $characteristicsPath = database_path('seeders/data/characteristics.csv');
        $valuesPath = database_path('seeders/data/product_characteristic_values.csv');

        if (! is_file($characteristicsPath) || ! is_file($valuesPath)) {
            throw new RuntimeException('Не найдены CSV-файлы характеристик и их значений.');
        }

        $statsByCharacteristic = $this->collectValueStats($valuesPath);
        $rows = $this->readCsv($characteristicsPath);
        $titleCounts = [];

        foreach ($rows as $row) {
            $titleKey = mb_strtolower(trim((string) $row['title']));
            $titleCounts[$titleKey] = ($titleCounts[$titleKey] ?? 0) + 1;
        }

        $measureIdsByTitle = [];
        foreach (DB::table('measures')->get(['id', 'title']) as $measure) {
            $measureIdsByTitle[mb_strtolower($measure->title)] = (int) $measure->id;
        }

        $timestamp = now();
        $records = [];
        $options = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $title = trim((string) $row['title']);
            if ($titleCounts[mb_strtolower($title)] > 1) {
                $title .= " (#{$id})";
            }

            $sourceMeasurement = trim((string) ($row['measurement'] ?? ''));
            $measureId = $sourceMeasurement === ''
                ? null
                : ($measureIdsByTitle[mb_strtolower($sourceMeasurement)] ?? null);
            $stats = $statsByCharacteristic[$id] ?? null;
            $type = $this->typeFor($stats);

            $records[] = [
                'id' => $id,
                'title' => $title,
                'slug' => substr(Str::slug($title), 0, 100),
                'type' => $type,
                'measure_id' => $measureId,
                'is_multiple' => $stats['is_multiple'] ?? false,
                'is_active' => (int) ($row['status'] ?? -9) !== -9,
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
                'deleted_at' => null,
            ];

            if ($type === 'list') {
                foreach (array_values($stats['values'] ?? []) as $sortOrder => $value) {
                    $options[] = [
                        'characteristic_id' => $id,
                        'value' => $value,
                        'sort_order' => $sortOrder,
                        'deleted_at' => null,
                    ];
                }
            }
        }

        DB::transaction(function () use ($records, $options): void {
            foreach ($records as $record) {
                $id = $record['id'];
                $baseTitle = $record['title'];
                $title = $baseTitle;
                $attempt = 1;

                while (DB::table('characteristics')->where('title', $title)->where('id', '!=', $id)->exists()) {
                    $suffix = $attempt === 1 ? " (#{$id})" : " (#{$id}-{$attempt})";
                    $title = mb_substr($baseTitle, 0, 255 - mb_strlen($suffix)).$suffix;
                    $attempt++;
                }

                $record['title'] = $title;
                $record['slug'] = substr(Str::slug($title), 0, 100);
                $existing = DB::table('characteristics')->where('id', $id)->exists();
                if ($existing) {
                    unset($record['id'], $record['created_at']);
                    DB::table('characteristics')->where('id', $id)->update($record);
                } else {
                    DB::table('characteristics')->insert($record);
                }
            }

            foreach (array_chunk($options, 500) as $optionChunk) {
                DB::table('characteristic_options')->upsert(
                    $optionChunk,
                    ['characteristic_id', 'value'],
                    ['sort_order', 'deleted_at'],
                );
            }
        });

        $this->command?->info('Импортировано характеристик: '.count($records));
        $this->command?->info('Импортировано вариантов характеристик: '.count($options));
    }

    /**
     * @return array<int, array{
     *     all_numeric: bool,
     *     has_decimal: bool,
     *     all_boolean: bool,
     *     values: array<string, string>|null,
     *     is_multiple: bool
     * }>
     */
    private function collectValueStats(string $path): array
    {
        /** @var array<int, array{
         *     all_numeric: bool,
         *     has_decimal: bool,
         *     all_boolean: bool,
         *     values: array<string, string>|null,
         *     is_multiple: bool
         * }> $statsByCharacteristic
         */
        $statsByCharacteristic = [];
        $lastPair = null;
        $lastValue = null;

        foreach ($this->iterateCsv($path) as $row) {
            $characteristicId = (int) $row['attribute_id'];
            $productId = (int) $row['product_id'];
            $value = trim((string) ($row['value'] ?? ''));

            if ($value === '') {
                continue;
            }

            if (! isset($statsByCharacteristic[$characteristicId])) {
                $statsByCharacteristic[$characteristicId] = [
                    'all_numeric' => true,
                    'has_decimal' => false,
                    'all_boolean' => true,
                    'values' => [],
                    'is_multiple' => false,
                ];
            }

            $stats = &$statsByCharacteristic[$characteristicId];
            $normalizedValue = mb_strtolower($value);
            $isNumeric = preg_match('/^-?\d+(?:[.,]\d+)?$/u', $value) === 1;
            $stats['all_numeric'] = $stats['all_numeric'] && $isNumeric;
            $stats['has_decimal'] = $stats['has_decimal'] || ($isNumeric && strpbrk($value, '.,') !== false);
            $stats['all_boolean'] = $stats['all_boolean'] && isset(self::BOOLEAN_VALUES[$normalizedValue]);

            if ($stats['values'] !== null) {
                $stats['values'][$normalizedValue] ??= $value;
                if (count($stats['values']) > self::LIST_OPTION_LIMIT) {
                    $stats['values'] = null;
                }
            }

            $pair = "{$characteristicId}:{$productId}";
            if ($pair === $lastPair && $normalizedValue !== $lastValue) {
                $stats['is_multiple'] = true;
            }

            $lastPair = $pair;
            $lastValue = $normalizedValue;
            unset($stats);
        }

        foreach ($statsByCharacteristic as &$stats) {
            if ($stats['values'] !== null) {
                ksort($stats['values'], SORT_NATURAL | SORT_FLAG_CASE);
            }
        }
        unset($stats);

        return $statsByCharacteristic;
    }

    /**
     * @param  array{
     *     all_numeric: bool,
     *     has_decimal: bool,
     *     all_boolean: bool,
     *     values: array<string, string>|null,
     *     is_multiple: bool
     * }|null  $stats
     */
    private function typeFor(?array $stats): string
    {
        if ($stats === null) {
            return 'string';
        }

        if ($stats['all_numeric']) {
            return $stats['has_decimal'] ? 'decimal' : 'int';
        }

        if ($stats['all_boolean']) {
            return 'bool';
        }

        return $stats['values'] !== null ? 'list' : 'string';
    }
}
