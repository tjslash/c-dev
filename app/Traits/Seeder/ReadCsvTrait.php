<?php

namespace App\Traits\Seeder;

use Generator;

trait ReadCsvTrait
{
    /**
     * Читает CSV-файл и возвращает его содержимое в виде массива ассоциативных массивов.
     *
     * @param  string  $path  Путь к CSV-файлу
     * @return list<array<string, string|null>> Массив строк CSV, где каждая строка представлена ассоциативным массивом
     */
    private function readCsv(string $path): array
    {
        return iterator_to_array($this->iterateCsv($path), false);
    }

    /**
     * @return Generator<int, array<string, string|null>>
     */
    private function iterateCsv(string $path): Generator
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new \RuntimeException("Не удалось открыть CSV: {$path}");
        }

        try {
            $header = fgetcsv($handle, escape: '\\');

            if ($header === false) {
                return;
            }

            $header = array_map(
                fn ($column) => strtolower(trim($column)),
                $header
            );
            $header[0] = ltrim($header[0], "\xEF\xBB\xBF");

            $rows = [];
            $lineNumber = 1;
            while (($line = fgetcsv($handle, escape: '\\')) !== false) {
                $lineNumber++;

                if ($line === [null]) {
                    continue;
                }

                if (count($line) !== count($header)) {
                    throw new \RuntimeException(
                        "Количество столбцов в CSV не совпадает с заголовком: {$path}, строка {$lineNumber}"
                    );
                }

                yield array_combine($header, $line);
            }
        } finally {
            fclose($handle);
        }
    }
}
