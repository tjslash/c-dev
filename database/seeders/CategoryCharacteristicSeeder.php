<?php

namespace Database\Seeders;

use App\Traits\Seeder\ReadCsvTrait;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CategoryCharacteristicSeeder extends Seeder
{
    use ReadCsvTrait;

    public function run(): void
    {
        $linksPath = database_path('seeders/data/category_characteristics.csv');
        $characteristicsPath = database_path('seeders/data/characteristics.csv');

        if (! is_file($linksPath) || ! is_file($characteristicsPath)) {
            throw new RuntimeException('Не найдены CSV-файлы связей категорий и характеристик.');
        }

        $categoryIds = array_fill_keys(DB::table('categories')->pluck('id')->all(), true);
        $characteristicSettings = [];
        foreach ($this->iterateCsv($characteristicsPath) as $row) {
            $characteristicSettings[(int) $row['id']] = [
                'is_filterable' => (int) ($row['visible'] ?? 0) === 1,
                'sort_order' => (int) ($row['sort_order'] ?? 0),
            ];
        }

        $records = [];
        $invalidLinks = 0;

        foreach ($this->iterateCsv($linksPath) as $row) {
            $categoryId = (int) ($row['category_id'] ?? 0);
            $characteristicId = (int) ($row['characteristic_id'] ?? 0);

            if (! isset($categoryIds[$categoryId]) || ! isset($characteristicSettings[$characteristicId])) {
                $invalidLinks++;

                continue;
            }

            $records[] = [
                'id' => (int) $row['id'],
                'category_id' => $categoryId,
                'characteristic_id' => $characteristicId,
                'is_required' => false,
                'is_variant' => false,
                'is_filterable' => $characteristicSettings[$characteristicId]['is_filterable'],
                'is_short' => false,
                'sort_order' => $characteristicSettings[$characteristicId]['sort_order'],
            ];
        }

        DB::transaction(function () use ($records): void {
            foreach (array_chunk($records, 500) as $recordChunk) {
                DB::table('category_characteristics')->upsert(
                    $recordChunk,
                    ['id'],
                    ['category_id', 'characteristic_id', 'is_required', 'is_variant', 'is_filterable', 'is_short', 'sort_order'],
                );
            }
        });

        $this->command?->info('Импортировано связей категорий и характеристик: '.count($records));
        if ($invalidLinks > 0) {
            $this->command?->warn("Пропущено связей с отсутствующими категориями или характеристиками: {$invalidLinks}");
        }
    }
}
