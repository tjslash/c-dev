<?php

namespace Database\Seeders;

use App\Traits\Seeder\ReadCsvTrait;
use App\Traits\Seeder\UniqueSlugTrait;
use DateTimeInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ProductSeeder extends Seeder
{
    use ReadCsvTrait;
    use UniqueSlugTrait;

    public function run(): void
    {
        $path = database_path('seeders/data/products.csv');

        if (! is_file($path)) {
            throw new RuntimeException("CSV не найден: {$path}");
        }

        $categoryIds = array_fill_keys(DB::table('categories')->pluck('id')->all(), true);
        $manufacturerIds = array_fill_keys(DB::table('manufacturers')->pluck('id')->all(), true);
        $rows = $this->readCsv($path);
        $slugBases = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $title = trim((string) $row['title']);
            if ($title === '') {
                $this->command?->warn("У товара {$id} не заполнено название.");

                continue;
            }

            $slug = substr(
                Str::slug(trim((string) ($row['alias'] ?? '')))
                    ?: (Str::slug($title) ?: "product-{$id}"),
                0,
                255,
            );
            $slugBases[$slug] = ($slugBases[$slug] ?? 0) + 1;
        }

        $usedSlugs = [];
        $timestamp = now();
        $records = [];
        $skippedProducts = 0;
        $missingManufacturers = 0;
        $invalidMetadata = 0;

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $categoryId = (int) ($row['catid'] ?? 0);

            if (! isset($categoryIds[$categoryId])) {
                $skippedProducts++;

                continue;
            }

            $title = trim((string) $row['title']);
            if ($title === '') {
                $this->command?->warn("У товара {$id} не заполнено название.");

                continue;
            }

            $baseSlug = substr(
                Str::slug(trim((string) ($row['alias'] ?? '')))
                    ?: (Str::slug($title) ?: "product-{$id}"),
                0,
                255,
            );
            $slug = $this->uniqueSlug($baseSlug, $id, $slugBases[$baseSlug] > 1, $usedSlugs);

            $manufacturerId = (int) ($row['brand_id'] ?? 0);
            if (! isset($manufacturerIds[$manufacturerId])) {
                $manufacturerId = null;
                $missingManufacturers++;
            }

            $metadata = [];
            $metadataJson = trim((string) ($row['meta_json'] ?? ''));
            if ($metadataJson !== '') {
                $decodedMetadata = json_decode($metadataJson, true);
                if (is_array($decodedMetadata)) {
                    $metadata = $decodedMetadata;
                } else {
                    $invalidMetadata++;
                }
            }

            $metaTitle = $metadata['title'] ?? $row['metatitle'] ?? null;
            $metaDescription = $metadata['description'] ?? $row['metadesc'] ?? null;

            $records[] = [
                'id' => $id,
                'category_id' => $categoryId,
                'manufacturer_id' => $manufacturerId,
                'title' => $title,
                'slug' => $slug,
                'description' => $row['introtext'] ?? null,
                'in_stock' => (int) ($row['presence'] ?? 0) === 1 || (int) ($row['has_stock_variant'] ?? 0) === 1,
                'is_active' => (int) ($row['published'] ?? 0) === 1,
                'meta_title' => $this->limitText($metaTitle, 255),
                'meta_description' => $this->limitText($metaDescription, 500),
                'created_at' => $this->sourceTimestamp($row['created'] ?? null, $timestamp),
                'updated_at' => $this->sourceTimestamp($row['modified'] ?? null, $timestamp),
                'deleted_at' => null,
            ];
        }

        DB::transaction(function () use ($records): void {
            foreach (array_chunk($records, 500) as $recordChunk) {
                DB::table('products')->upsert(
                    $recordChunk,
                    ['id'],
                    [
                        'category_id',
                        'manufacturer_id',
                        'title',
                        'slug',
                        'description',
                        'in_stock',
                        'is_active',
                        'meta_title',
                        'meta_description',
                        'updated_at',
                        'deleted_at',
                    ],
                );
            }
        });

        $this->command?->info('Импортировано товаров: '.count($records));
        if ($skippedProducts > 0) {
            $this->command?->warn("Пропущено товаров без импортируемой категории: {$skippedProducts}");
        }
        if ($missingManufacturers > 0) {
            $this->command?->warn("Товары без найденного производителя сохранены без производителя: {$missingManufacturers}");
        }
        if ($invalidMetadata > 0) {
            $this->command?->warn("У товаров пропущено некорректных meta_json: {$invalidMetadata}");
        }
    }

    private function limitText(mixed $value, int $limit): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return mb_substr(trim($value), 0, $limit);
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
