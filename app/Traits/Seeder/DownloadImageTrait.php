<?php

namespace App\Traits\Seeder;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

trait DownloadImageTrait
{
    /**
     * Скачивает изображение и возвращает относительный путь на диске 'public'.
     * Возвращает null, если исходной картинки нет / не удалось скачать.
     *
     * @param  string|null  $sourcePath  Исходный путь к изображению
     * @param  string  $dir  Директория для сохранения изображения
     * @return string|null Относительный путь к сохраненному изображению или null в случае ошибки
     */
    private function downloadImage(?string $sourcePath, string $dir): ?string
    {
        return $this->downloadFile($sourcePath, $dir);
    }

    /**
     * Downloads a file and returns its relative path on the public disk.
     */
    private function downloadFile(?string $sourcePath, string $dir): ?string
    {
        if ($sourcePath === null || trim($sourcePath) === '') {
            return null;
        }

        $cfg = config('seeders.images');
        $disk = Storage::disk($cfg['disk']);

        // basename из URL: '/upload/categories/60_1730093923.png' -> '60_1730093923.png'
        $basename = basename(parse_url($sourcePath, PHP_URL_PATH) ?: $sourcePath);
        $basename = preg_replace('/[^A-Za-z0-9._-]/', '_', $basename);
        if ($basename === '' || $basename === '.') {
            return null;
        }

        $relativePath = "{$dir}/{$basename}";

        // Уже скачано — пропускаем
        if ($cfg['skip_existing'] && ! $cfg['overwrite'] && $disk->exists($relativePath)) {
            return $relativePath;
        }

        $url = rtrim($cfg['base_url'], '/').'/'.ltrim($sourcePath, '/');

        for ($attempt = 0; $attempt <= $cfg['retries']; $attempt++) {
            try {
                $response = Http::timeout($cfg['timeout'])
                    ->retry(1, 200) // одна внутренняя попытка для сетевых сбоев
                    ->withOptions(['stream' => false])
                    ->get($url);

                if ($response->successful()) {
                    $disk->put($relativePath, $response->body());

                    return $relativePath;
                }

                $this->command->warn("    ! {$url} -> HTTP {$response->status()}");
                // 4xx — нет смысла ретраить
                if ($response->clientError()) {
                    return null;
                }
            } catch (\Throwable $e) {
                $this->command->warn("    ! {$url} -> {$e->getMessage()} (попытка ".($attempt + 1).')');
            }

            usleep(300_000); // 300 мс
        }

        return null;
    }
}
