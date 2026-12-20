<?php

use App\Traits\Seeder\ReadCsvTrait;

test('reads CSV rows using their own normalized headers', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'csv-');
    file_put_contents($path, "\xEF\xBB\xBFID,Title,Alias,Image,Introtext,Published\n\n5,Vendor,vendor,/img.png,\"Intro, with comma\",1\n");

    $reader = new class
    {
        use ReadCsvTrait;

        public function rows(string $path): array
        {
            return $this->readCsv($path);
        }
    };

    try {
        $rows = $reader->rows($path);
    } finally {
        unlink($path);
    }

    expect($rows)->toBe([
        [
            'id' => '5',
            'title' => 'Vendor',
            'alias' => 'vendor',
            'image' => '/img.png',
            'introtext' => 'Intro, with comma',
            'published' => '1',
        ],
    ]);
});

test('returns no rows for an empty CSV file', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'csv-');
    file_put_contents($path, '');

    $reader = new class
    {
        use ReadCsvTrait;

        public function rows(string $path): array
        {
            return $this->readCsv($path);
        }
    };

    try {
        expect($reader->rows($path))->toBe([]);
    } finally {
        unlink($path);
    }
});

test('rejects rows with a different number of columns than the header', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'csv-');
    file_put_contents($path, "id,title\n1,Category,Extra\n");

    $reader = new class
    {
        use ReadCsvTrait;

        public function rows(string $path): array
        {
            return $this->readCsv($path);
        }
    };

    try {
        expect(fn () => $reader->rows($path))
            ->toThrow(RuntimeException::class, "Количество столбцов в CSV не совпадает с заголовком: {$path}, строка 2");
    } finally {
        unlink($path);
    }
});

test('throws when the CSV file cannot be opened', function (): void {
    $path = sys_get_temp_dir().'/missing-'.uniqid().'.csv';

    $reader = new class
    {
        use ReadCsvTrait;

        public function rows(string $path): array
        {
            return $this->readCsv($path);
        }
    };

    expect(fn () => $reader->rows($path))
        ->toThrow(RuntimeException::class, "Не удалось открыть CSV: {$path}");
});
