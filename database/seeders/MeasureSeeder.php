<?php

namespace Database\Seeders;

use App\Traits\Seeder\ReadCsvTrait;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class MeasureSeeder extends Seeder
{
    use ReadCsvTrait;

    public function run(): void
    {
        $path = database_path('seeders/data/measures.csv');

        if (! is_file($path)) {
            throw new RuntimeException("CSV не найден: {$path}");
        }

        $rows = $this->readCsv($path);
        $usedSigns = [];
        $timestamp = now();
        $records = [];

        foreach ($rows as $row) {
            $title = trim((string) $row['measurement']);
            if ($title === '') {
                continue;
            }

            $baseSign = substr(Str::slug($title) ?: 'measure', 0, 30);
            $sign = $baseSign;
            $suffix = 2;
            while (isset($usedSigns[$sign])) {
                $suffixText = "-{$suffix}";
                $sign = substr($baseSign, 0, 30 - strlen($suffixText)).$suffixText;
                $suffix++;
            }
            $usedSigns[$sign] = true;

            $records[] = [
                'title' => $title,
                'sign' => $sign,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
                'deleted_at' => null,
            ];
        }

        DB::table('measures')->upsert(
            $records,
            ['title'],
            ['sign', 'updated_at', 'deleted_at'],
        );

        $this->command?->info('Импортировано единиц измерения: '.count($records));
    }
}
