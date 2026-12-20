<?php

use App\Models\Characteristic;
use Database\Seeders\CharacteristicSeeder;
use Database\Seeders\MeasureSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

it('imports measurements and infers data types and options from legacy values', function (): void {
    $this->seed([
        MeasureSeeder::class,
        CharacteristicSeeder::class,
    ]);

    $dimension = Characteristic::query()->findOrFail(5692);
    $depth = Characteristic::query()->findOrFail(5703);

    expect($dimension->type)->toBe('list')
        ->and($dimension->measure?->title)->toBe('мм')
        ->and($dimension->options()->exists())->toBeTrue()
        ->and($depth->type)->toBe('int');

    expect(DB::table('characteristics')->whereRaw('length(slug) > 100')->count())->toBe(0)
        ->and(DB::table('characteristics')->whereRaw('length(slug) = 100')->exists())->toBeTrue();
});

it('preserves characteristic ids and options when titles conflict with existing or imported records', function (): void {
    $disk = Storage::fake('characteristic-seeder-test');
    $disk->put('seeders/data/characteristics.csv', "id,title\n10,Length\n11,Café\n12,Cafe\n");
    $disk->put('seeders/data/product_characteristic_values.csv', "id,attribute_id,product_id,value\n1,10,1,Red\n2,11,1,Green\n3,12,1,Blue\n");

    DB::table('characteristics')->insert([
        ['id' => 7, 'title' => 'Length', 'type' => 'string'],
        ['id' => 8, 'title' => 'Length (#10)', 'type' => 'string'],
    ]);

    $originalDatabasePath = app()->databasePath();
    app()->useDatabasePath($disk->path(''));

    try {
        $this->seed(CharacteristicSeeder::class);
        $this->seed(CharacteristicSeeder::class);
    } finally {
        app()->useDatabasePath($originalDatabasePath);
    }

    $this->assertDatabaseHas('characteristics', ['id' => 7, 'title' => 'Length', 'type' => 'string']);
    $this->assertDatabaseHas('characteristics', ['id' => 8, 'title' => 'Length (#10)', 'type' => 'string']);
    $this->assertDatabaseHas('characteristics', ['id' => 10, 'title' => 'Length (#10-2)', 'type' => 'list']);
    $this->assertDatabaseHas('characteristic_options', ['characteristic_id' => 10, 'value' => 'Red']);
    $this->assertDatabaseHas('characteristics', ['id' => 11, 'title' => 'Café', 'type' => 'list']);
    $this->assertDatabaseHas('characteristic_options', ['characteristic_id' => 11, 'value' => 'Green']);
    $this->assertDatabaseHas('characteristic_options', ['characteristic_id' => 12, 'value' => 'Blue']);
    $expectedTitle = DB::getDriverName() === 'mysql' ? 'Cafe (#12)' : 'Cafe';
    expect(DB::table('characteristics')->where('id', 12)->value('title'))->toBe($expectedTitle)
        ->and(DB::table('characteristic_options')->count())->toBe(3);
});
