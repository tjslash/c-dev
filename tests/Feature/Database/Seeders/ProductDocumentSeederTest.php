<?php

use Database\Seeders\ProductDocumentSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

it('stores imported documents and derives their type and size from public files', function (): void {
    config(['seeders.images.base_url' => 'https://seed-files.test']);
    Storage::fake('public');
    Http::preventStrayRequests();
    Http::fake([
        'https://seed-files.test/upload/documents/*' => Http::response('document-data', 200),
    ]);

    DB::table('categories')->insert([
        'id' => 1,
        'title' => 'Test category',
        'slug' => 'test-category',
        'path' => '1/',
        'depth' => 0,
        'is_active' => true,
        'sort_order' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('products')->insert([
        'id' => 310,
        'category_id' => 1,
        'title' => 'Test product',
        'slug' => 'test-product',
        'in_stock' => true,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->seed(ProductDocumentSeeder::class);

    $this->assertDatabaseHas('product_documents', [
        'id' => 2956,
        'product_id' => 310,
        'file_path' => 'documents/310/2956/orign_175559600154.docx',
        'file_type' => 'docx',
        'file_size' => strlen('document-data'),
    ]);
    Storage::disk('public')->assertExists('documents/310/2956/orign_175559600154.docx');
    Http::assertSent(fn ($request): bool => $request->url() === 'https://seed-files.test/upload/documents/2025/08/19/orign_175559600154.docx');
});
