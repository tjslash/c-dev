<?php

namespace Database\Seeders;

use App\Traits\Seeder\ReadCsvTrait;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CurrencySeeder extends Seeder
{
    use ReadCsvTrait;

    public function run(): void
    {
        $path = database_path('seeders/data/currencies.csv');

        if (! is_file($path)) {
            throw new RuntimeException("CSV не найден: {$path}");
        }

        $records = array_map(
            /**
             * @param  array<string, string|null>  $row
             * @return array{id: int, name: string, sign: string, code: string, visible: bool}
             */
            fn (array $row): array => [
                'id' => (int) $row['id'],
                'name' => trim((string) $row['name']),
                'sign' => trim((string) $row['sign']),
                'code' => trim((string) $row['code']),
                'visible' => (int) ($row['visible'] ?? 0) === 1,
            ],
            $this->readCsv($path),
        );

        DB::table('currencies')->upsert(
            $records,
            ['id'],
            ['name', 'sign', 'code', 'visible'],
        );

        $this->command?->info('Импортировано валют: '.count($records));
    }
}
