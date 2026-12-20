<?php

namespace Database\Seeders;

use App\Traits\Seeder\DownloadImageTrait;
use App\Traits\Seeder\ReadCsvTrait;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductImageSeeder extends Seeder
{
    use DownloadImageTrait;
    use ReadCsvTrait;

    public function run(): void
    {
        $path = database_path('seeders/data/product_images.csv');

        if (! is_file($path)) {
            throw new RuntimeException("CSV не найден: {$path}");
        }

        $productTitles = DB::table('products')->pluck('title', 'id')->all();
        $records = [];
        $skippedProducts = 0;
        $importedCount = 0;

        foreach ($this->iterateCsv($path) as $row) {
            $id = (int) $row['id'];
            $productId = (int) ($row['product_id'] ?? 0);

            if (! isset($productTitles[$productId])) {
                $skippedProducts++;

                continue;
            }

            $sourcePath = trim((string) ($row['file_path'] ?? ''));
            if ($sourcePath === '') {
                throw new RuntimeException("У изображения {$id} не указан исходный путь.");
            }

            $filePath = $this->downloadFile($sourcePath, "products/{$productId}/images/{$id}");
            if ($filePath === null) {
                $this->command?->warn("Не удалось скачать изображение {$id}: {$sourcePath}");

                continue;
            }

            $records[] = [
                'id' => $id,
                'product_id' => $productId,
                'file_path' => $filePath,
                'alt' => $productTitles[$productId],
                'is_main' => (int) ($row['is_main'] ?? 0) === 1,
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'deleted_at' => null,
            ];
            $importedCount++;

            if (count($records) >= 500) {
                $this->upsert($records);
                $records = [];
            }
        }

        if ($records !== []) {
            $this->upsert($records);
        }

        $this->command?->info("Импортировано изображений товаров: {$importedCount}");
        if ($skippedProducts > 0) {
            $this->command?->warn("Пропущено изображений товаров без импортируемого товара: {$skippedProducts}");
        }
    }

    /**
     * @param  list<array<string, mixed>>  $records
     */
    private function upsert(array $records): void
    {
        DB::table('product_images')->upsert(
            $records,
            ['id'],
            ['product_id', 'file_path', 'alt', 'is_main', 'sort_order', 'deleted_at'],
        );
    }
}
