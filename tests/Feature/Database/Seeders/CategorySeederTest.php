<?php

use App\Models\Category;
use Database\Seeders\CategorySeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

it('preserves legacy ids and computes materialized paths after filtering the source root', function (): void {
    config(['seeders.images.base_url' => 'https://seed-images.test']);
    Storage::fake('public');
    Http::preventStrayRequests();
    Http::fake([
        'https://seed-images.test/*' => Http::response('image-data', 200),
    ]);

    $this->seed(CategorySeeder::class);

    $root = Category::query()->findOrFail(20);
    $child = Category::query()->findOrFail(40);

    expect($root->path)->toBe('20/')
        ->and($root->depth)->toBe(0)
        ->and($root->title)->toBe('Дорожно-строительная техника (#20)')
        ->and($root->image)->toBe('categories/20/20_1782368222.png')
        ->and($child->path)->toBe('20/40/')
        ->and($child->depth)->toBe(1);

    Storage::disk('public')->assertExists($root->image);
});
