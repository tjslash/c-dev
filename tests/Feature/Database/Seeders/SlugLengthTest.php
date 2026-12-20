<?php

use Database\Seeders\CategorySeeder;
use Database\Seeders\ManufacturerSeeder;
use Database\Seeders\MeasureSeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

it('preserves unique slugs and signs when long source values share a prefix', function (): void {
    $disk = Storage::fake('seeder-slug-test');
    $longAlias = str_repeat('a', 255);
    $longSign = str_repeat('b', 30);
    $disk->put('seeders/data/categories.csv', "id,title,alias\n1,Category one,{$longAlias}first\n2,Category two,{$longAlias}second\n");
    $disk->put('seeders/data/manufacturers.csv', "id,title,alias\n1,Manufacturer one,{$longAlias}first\n2,Manufacturer two,{$longAlias}second\n");
    $disk->put('seeders/data/products.csv', "id,title,alias,catid\n1,Product one,{$longAlias}first,1\n2,Product two,{$longAlias}second,1\n");
    $disk->put('seeders/data/measures.csv', "measurement\n{$longSign}first\n{$longSign}second\n");

    $originalDatabasePath = app()->databasePath();
    app()->useDatabasePath($disk->path(''));

    try {
        $this->seed([CategorySeeder::class, ManufacturerSeeder::class, MeasureSeeder::class, ProductSeeder::class]);
    } finally {
        app()->useDatabasePath($originalDatabasePath);
    }

    $expectedSlugs = [str_repeat('a', 253).'-1', str_repeat('a', 253).'-2'];
    expect(DB::table('categories')->orderBy('id')->pluck('slug')->all())->toBe($expectedSlugs)
        ->and(DB::table('manufacturers')->orderBy('id')->pluck('slug')->all())->toBe($expectedSlugs)
        ->and(DB::table('products')->orderBy('id')->pluck('slug')->all())->toBe($expectedSlugs)
        ->and(DB::table('measures')->orderBy('id')->pluck('sign')->all())->toBe([
            $longSign,
            str_repeat('b', 28).'-2',
        ]);
});
