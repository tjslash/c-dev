<?php

namespace Database\Seeders;

use App\Traits\Seeder\DownloadImageTrait;
use App\Traits\Seeder\ReadCsvTrait;
use App\Traits\Seeder\UniqueSlugTrait;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * @phpstan-type CategoryRow array{
 *     id: int,
 *     parent_id: int|null,
 *     title: string,
 *     slug: string,
 *     image: string|null,
 *     description: string|null,
 *     is_active: bool,
 *     sort_order: int,
 *     depth: int
 * }
 */
class CategorySeeder extends Seeder
{
    use DownloadImageTrait;
    use ReadCsvTrait;
    use UniqueSlugTrait;

    public function run(): void
    {
        $path = database_path('seeders/data/categories.csv');

        if (! is_file($path)) {
            throw new RuntimeException("CSV не найден: {$path}");
        }

        $rows = array_map(
            /**
             * @param  array<string, string|null>  $row
             * @return CategoryRow
             */
            fn (array $row): array => [
                'id' => (int) $row['id'],
                'parent_id' => filled($row['parent_id'] ?? null) && (int) $row['parent_id'] !== 0
                    ? (int) $row['parent_id']
                    : null,
                'title' => trim((string) $row['title']),
                'slug' => substr(
                    Str::slug(trim((string) ($row['alias'] ?? '')))
                        ?: (Str::slug(trim((string) $row['title'])) ?: "category-{$row['id']}"),
                    0,
                    255,
                ),
                'image' => filled($row['image'] ?? null) ? trim((string) $row['image']) : null,
                'description' => $row['description'] ?? null,
                'is_active' => (int) ($row['published'] ?? 0) === 1,
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'depth' => 0,
            ],
            $this->readCsv($path),
        );

        $rowsById = [];
        foreach ($rows as $row) {
            if (isset($rowsById[$row['id']])) {
                throw new RuntimeException("Повторяется id категории {$row['id']}");
            }

            $rowsById[$row['id']] = $row;
        }

        foreach ($rowsById as $id => &$row) {
            if ($row['parent_id'] !== null && ! isset($rowsById[$row['parent_id']])) {
                $this->command?->warn("Родитель категории {$id} не импортируется; категория будет корневой.");
                $row['parent_id'] = null;
            }
        }
        unset($row);

        $titleCounts = [];
        $slugCounts = [];
        foreach ($rowsById as $row) {
            $titleKey = mb_strtolower($row['title']);
            $titleCounts[$titleKey] = ($titleCounts[$titleKey] ?? 0) + 1;
            $baseSlug = $row['slug'];
            $slugCounts[$baseSlug] = ($slugCounts[$baseSlug] ?? 0) + 1;
        }

        $usedSlugs = [];
        foreach ($rowsById as $id => &$row) {
            if ($titleCounts[mb_strtolower($row['title'])] > 1) {
                $row['title'] .= " (#{$id})";
            }

            $baseSlug = $row['slug'];
            $row['slug'] = $this->uniqueSlug($baseSlug, $id, $slugCounts[$baseSlug] > 1, $usedSlugs);
        }
        unset($row);

        foreach ($rowsById as $id => &$row) {
            $depth = 0;
            $current = $row;
            $seen = [];

            while ($current['parent_id'] !== null) {
                if (isset($seen[$current['id']])) {
                    throw new RuntimeException("Циклическая ссылка в дереве категорий: id={$id}");
                }

                $seen[$current['id']] = true;
                $current = $rowsById[$current['parent_id']];
                $depth++;
            }

            $row['depth'] = $depth;
        }
        unset($row);

        $rows = array_values($rowsById);
        usort($rows, fn (array $a, array $b): int => [$a['depth'], $a['id']] <=> [$b['depth'], $b['id']]);

        $timestamp = now();
        $paths = [];
        $records = [];

        foreach ($rows as $row) {
            $parentPath = $row['parent_id'] === null ? '' : $paths[$row['parent_id']];
            $pathValue = $parentPath.$row['id'].'/';
            if (mb_strlen($pathValue) > 500 || $row['depth'] > 255) {
                throw new RuntimeException("Превышена допустимая длина пути категории {$row['id']}");
            }

            $image = $this->downloadImage($row['image'], "categories/{$row['id']}");
            $paths[$row['id']] = $pathValue;

            $records[] = [
                'id' => $row['id'],
                'title' => $row['title'],
                'slug' => $row['slug'],
                'image' => $image,
                'description' => $row['description'],
                'is_active' => $row['is_active'],
                'sort_order' => $row['sort_order'],
                'path' => $pathValue,
                'depth' => $row['depth'],
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
                'deleted_at' => null,
            ];
        }

        DB::table('categories')->upsert(
            $records,
            ['id'],
            ['title', 'slug', 'image', 'description', 'is_active', 'sort_order', 'path', 'depth', 'updated_at', 'deleted_at'],
        );

        $this->command?->info('Импортировано категорий: '.count($records));
    }
}
