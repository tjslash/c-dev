<?php

use App\Traits\Seeder\DownloadImageTrait;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class);

function imageDownloader(): object
{
    return new class
    {
        use DownloadImageTrait;

        public object $command;

        public function fetch(?string $sourcePath, string $directory): ?string
        {
            return $this->downloadImage($sourcePath, $directory);
        }

        public function fetchFile(?string $sourcePath, string $directory): ?string
        {
            return $this->downloadFile($sourcePath, $directory);
        }
    };
}

function configureImageDownloader(): void
{
    config([
        'seeders.images.base_url' => 'https://images.example.test',
        'seeders.images.disk' => 'public',
        'seeders.images.timeout' => 2,
        'seeders.images.retries' => 0,
        'seeders.images.skip_existing' => true,
        'seeders.images.overwrite' => false,
    ]);
}

it('returns null when the source path is missing or has no filename', function (): void {
    configureImageDownloader();
    Storage::fake('public');
    Http::fake();

    $downloader = imageDownloader();

    expect($downloader->fetch(null, 'categories'))->toBeNull()
        ->and($downloader->fetch('   ', 'categories'))->toBeNull()
        ->and($downloader->fetch('/', 'categories'))->toBeNull();

    Http::assertNothingSent();
});

it('returns an existing image without making an HTTP request', function (): void {
    configureImageDownloader();
    Storage::fake('public');
    Storage::disk('public')->put('categories/already.png', 'existing');
    Http::fake();

    $downloader = imageDownloader();

    expect($downloader->fetch('/uploads/already.png', 'categories'))
        ->toBe('categories/already.png');

    Http::assertNothingSent();
});

it('downloads a successful response to the configured disk', function (): void {
    configureImageDownloader();
    Storage::fake('public');
    Http::fake([
        'https://images.example.test/uploads/item.png' => Http::response('image-data', 200),
    ]);

    $downloader = imageDownloader();

    expect($downloader->fetch('/uploads/item.png', 'categories'))
        ->toBe('categories/item.png');

    Storage::disk('public')->assertExists('categories/item.png');
    expect(Storage::disk('public')->get('categories/item.png'))->toBe('image-data');
    Http::assertSent(fn ($request): bool => $request->url() === 'https://images.example.test/uploads/item.png');
});

it('downloads documents to nested public-disk paths', function (): void {
    configureImageDownloader();
    Storage::fake('public');
    Http::preventStrayRequests();
    Http::fake([
        'https://images.example.test/upload/documents/manual.pdf' => Http::response('document-data', 200),
    ]);

    $downloader = imageDownloader();

    expect($downloader->fetchFile('/upload/documents/manual.pdf', 'documents/12/45'))
        ->toBe('documents/12/45/manual.pdf');

    Storage::disk('public')->assertExists('documents/12/45/manual.pdf');
    expect(Storage::disk('public')->get('documents/12/45/manual.pdf'))->toBe('document-data');
    Http::assertSent(fn ($request): bool => $request->url() === 'https://images.example.test/upload/documents/manual.pdf');
});

it('returns null and warns when the image server rejects the request', function (): void {
    configureImageDownloader();
    Storage::fake('public');
    Http::fake([
        'https://images.example.test/uploads/missing.png' => Http::response('', 404),
    ]);
    $downloader = imageDownloader();
    $downloader->command = Mockery::mock();
    $downloader->command->shouldReceive('warn')->once()->withArgs(
        fn (string $message): bool => str_contains($message, 'HTTP 404')
    );

    expect($downloader->fetch('/uploads/missing.png', 'categories'))->toBeNull();

    Http::assertSentCount(1);
    Storage::disk('public')->assertMissing('categories/missing.png');
});

it('warns and returns null after a server error', function (): void {
    configureImageDownloader();
    Storage::fake('public');
    Http::fake([
        'https://images.example.test/uploads/unavailable.png' => Http::response('', 500),
    ]);
    $downloader = imageDownloader();
    $downloader->command = Mockery::mock();
    $downloader->command->shouldReceive('warn')->once()->withArgs(
        fn (string $message): bool => str_contains($message, 'HTTP 500')
    );

    expect($downloader->fetch('/uploads/unavailable.png', 'categories'))->toBeNull();

    Http::assertSentCount(1);
    Storage::disk('public')->assertMissing('categories/unavailable.png');
});

it('warns and returns null when the HTTP client throws', function (): void {
    configureImageDownloader();
    Storage::fake('public');
    Http::fake(fn () => throw new RuntimeException('network unavailable'));
    $downloader = imageDownloader();
    $downloader->command = Mockery::mock();
    $downloader->command->shouldReceive('warn')->once()->withArgs(
        fn (string $message): bool => str_contains($message, 'network unavailable')
    );

    expect($downloader->fetch('/uploads/network-error.png', 'categories'))->toBeNull();

    Storage::disk('public')->assertMissing('categories/network-error.png');
});
