<?php

namespace Database\Seeders;

use App\Traits\Seeder\DownloadImageTrait;
use App\Traits\Seeder\ReadCsvTrait;
use DateTimeInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProductDocumentSeeder extends Seeder
{
    use DownloadImageTrait;
    use ReadCsvTrait;

    public function run(): void
    {
        $path = database_path('seeders/data/product_documents.csv');

        if (! is_file($path)) {
            throw new RuntimeException("CSV не найден: {$path}");
        }

        $productIds = array_fill_keys(DB::table('products')->pluck('id')->all(), true);
        $records = [];
        $timestamp = now();
        $skippedProducts = 0;
        $importedCount = 0;

        foreach ($this->iterateCsv($path) as $row) {
            $id = (int) $row['id'];
            $productId = (int) ($row['product_id'] ?? 0);

            if (! isset($productIds[$productId])) {
                $skippedProducts++;

                continue;
            }

            $sourcePath = trim((string) ($row['file_path'] ?? ''));
            if ($sourcePath === '') {
                throw new RuntimeException("У документа {$id} не указан исходный путь.");
            }

            $filePath = $this->downloadFile($sourcePath, "documents/{$productId}/{$id}");
            if ($filePath === null) {
                throw new RuntimeException("Не удалось скачать документ {$id}: {$sourcePath}");
            }

            $fileType = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            if ($fileType === '' || mb_strlen($fileType) > 16) {
                throw new RuntimeException("Не удалось определить тип документа {$id} по пути {$filePath}");
            }

            $fileSize = Storage::disk('public')->size($filePath);
            if ($fileSize > 4_294_967_295) {
                throw new RuntimeException("Размер документа {$id} превышает допустимый.");
            }

            $records[] = [
                'id' => $id,
                'product_id' => $productId,
                'title' => trim((string) ($row['title'] ?? '')) ?: basename($filePath),
                'file_path' => $filePath,
                'file_type' => $fileType,
                'file_size' => $fileSize,
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'created_at' => $this->sourceTimestamp($row['created'] ?? null, $timestamp),
                'updated_at' => $timestamp,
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

        $this->command?->info("Импортировано документов товаров: {$importedCount}");
        if ($skippedProducts > 0) {
            $this->command?->warn("Пропущено документов без импортируемого товара: {$skippedProducts}");
        }
    }

    /**
     * @param  list<array<string, mixed>>  $records
     */
    private function upsert(array $records): void
    {
        DB::table('product_documents')->upsert(
            $records,
            ['id'],
            ['product_id', 'title', 'file_path', 'file_type', 'file_size', 'sort_order', 'updated_at', 'deleted_at'],
        );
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
