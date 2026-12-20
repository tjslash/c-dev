<?php

namespace Database\Seeders;

use App\Traits\Seeder\DownloadImageTrait;
use App\Traits\Seeder\ReadCsvTrait;
use App\Traits\Seeder\UniqueSlugTrait;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ManufacturerSeeder extends Seeder
{
    use DownloadImageTrait;
    use ReadCsvTrait;
    use UniqueSlugTrait;

    public function run(): void
    {
        $path = database_path('seeders/data/manufacturers.csv');

        if (! is_file($path)) {
            throw new RuntimeException("CSV не найден: {$path}");
        }

        $rows = $this->readCsv($path);
        $titleCounts = [];
        $slugCounts = [];

        foreach ($rows as $row) {
            $title = trim((string) $row['title']);
            $titleKey = mb_strtolower($title);
            $slug = substr(
                Str::slug(trim((string) ($row['alias'] ?? '')))
                    ?: (Str::slug($title) ?: 'manufacturer-'.(int) $row['id']),
                0,
                255,
            );
            $titleCounts[$titleKey] = ($titleCounts[$titleKey] ?? 0) + 1;
            $slugCounts[$slug] = ($slugCounts[$slug] ?? 0) + 1;
        }

        $usedSlugs = [];
        $timestamp = now();
        $records = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $title = trim((string) $row['title']);
            $titleKey = mb_strtolower($title);
            if ($titleCounts[$titleKey] > 1) {
                $title .= " (#{$id})";
            }

            $baseSlug = substr(
                Str::slug(trim((string) ($row['alias'] ?? '')))
                    ?: (Str::slug(trim((string) $row['title'])) ?: "manufacturer-{$id}"),
                0,
                255,
            );
            $slug = $this->uniqueSlug($baseSlug, $id, $slugCounts[$baseSlug] > 1, $usedSlugs);

            $records[] = [
                'id' => $id,
                'title' => $title,
                'slug' => $slug,
                'description' => $row['description'] ?? null,
                'logo' => $this->downloadImage(
                    filled($row['image'] ?? null) ? trim((string) $row['image']) : null,
                    "manufacturers/{$id}",
                ),
                'is_active' => (int) ($row['is_active'] ?? 0) === 1,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
                'deleted_at' => null,
            ];
        }

        DB::table('manufacturers')->upsert(
            $records,
            ['id'],
            ['title', 'slug', 'description', 'logo', 'is_active', 'updated_at', 'deleted_at'],
        );

        $this->command?->info('Импортировано производителей: '.count($records));
    }
}
