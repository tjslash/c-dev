<?php

use App\Ai\Agents\AnalyzeProductSpecification;
use App\Enums\CharacteristicType;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\ProductSpecificationAnalyzer;
use App\Models\Category;
use App\Models\Characteristic;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Exceptions\AiException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('returns only valid values for characteristics in the selected category without saving them', function (): void {
    $category = Category::query()->create(['title' => 'Equipment', 'path' => '', 'depth' => 0]);
    $weight = Characteristic::query()->create(['title' => 'Weight', 'type' => CharacteristicType::Integer->value]);
    $voltage = Characteristic::query()->create(['title' => 'Voltage', 'type' => CharacteristicType::Decimal->value]);
    $colour = Characteristic::query()->create(['title' => 'Colour', 'type' => CharacteristicType::ListValue->value]);
    $active = Characteristic::query()->create(['title' => 'Active', 'type' => CharacteristicType::Boolean->value]);
    $dimensions = Characteristic::query()->create([
        'title' => 'Dimensions',
        'type' => CharacteristicType::Text->value,
        'is_multiple' => true,
    ]);
    $unavailable = Characteristic::query()->create(['title' => 'Unavailable', 'type' => CharacteristicType::Text->value]);
    $red = $colour->options()->create(['value' => 'Red']);
    $invalidOption = $unavailable->options()->create(['value' => 'Other']);
    $category->characteristics()->attach([$weight->id, $voltage->id, $colour->id, $active->id, $dimensions->id]);
    $file = UploadedFile::fake()->createWithContent('specification.txt', 'Weight: 25');

    AnalyzeProductSpecification::fake(function (string $prompt, Collection $attachments) use (
        $weight,
        $voltage,
        $colour,
        $active,
        $dimensions,
        $unavailable,
        $red,
        $invalidOption,
    ): array {
        expect($prompt)->toContain('"name":"Weight"', '"name":"Colour"', '"name":"Dimensions"', '"id":'.$red->id, 'Weight: 25');
        expect($attachments)->toBeEmpty();

        return [
            'characteristics' => [
                ['id' => $weight->id, 'values' => ['0']],
                ['id' => $voltage->id, 'values' => ['220,5']],
                ['id' => $colour->id, 'values' => [(string) $red->id]],
                ['id' => $active->id, 'values' => ['1']],
                ['id' => $dimensions->id, 'values' => ['100 x 200', '150 x 300']],
                ['id' => $colour->id, 'values' => [(string) $invalidOption->id]],
                ['id' => $unavailable->id, 'values' => ['not in selected category']],
                ['id' => 999_999, 'values' => ['unknown characteristic']],
            ],
        ];
    });

    $values = app(ProductSpecificationAnalyzer::class)->analyze($file, $category->id);

    expect($values)->toBe([
        $weight->id => '0',
        $voltage->id => '220.5',
        $colour->id => (string) $red->id,
        $active->id => '1',
        $dimensions->id => ['100 x 200', '150 x 300'],
    ]);

    $this->assertDatabaseCount('product_characteristic_values', 0);
});

it('does not send a document to AI when the category has no characteristics', function (): void {
    $category = Category::query()->create(['title' => 'Empty', 'path' => '', 'depth' => 0]);
    $file = UploadedFile::fake()->create('specification.pdf', 5, 'application/pdf');
    AnalyzeProductSpecification::fake()->preventStrayPrompts();

    $values = app(ProductSpecificationAnalyzer::class)->analyze($file, $category->id);

    expect($values)->toBe([]);
});

it('sends extracted text rather than a document attachment through the openai-compatible gateway', function (): void {
    config()->set('ai.default', 'openai-compatible');
    config()->set('ai.providers.openai-compatible', [
        'driver' => 'openai-compatible',
        'url' => 'https://ai.example.test/v1',
        'models' => ['text' => ['default' => 'test-model']],
    ]);
    $category = Category::query()->create(['title' => 'Equipment', 'path' => '', 'depth' => 0]);
    $weight = Characteristic::query()->create(['title' => 'Weight', 'type' => CharacteristicType::Integer->value]);
    $category->characteristics()->attach($weight);
    $file = UploadedFile::fake()->createWithContent('specification.txt', 'Вес: 25 кг');
    Http::preventStrayRequests();
    Http::fake([
        'https://ai.example.test/v1/chat/completions' => Http::response([
            'model' => 'test-model',
            'choices' => [[
                'finish_reason' => 'stop',
                'message' => [
                    'role' => 'assistant',
                    'content' => json_encode(['characteristics' => [['id' => $weight->id, 'values' => ['25']]]]),
                ],
            ]],
        ]),
    ]);

    $values = app(ProductSpecificationAnalyzer::class)->analyze($file, $category->id);

    expect($values)->toBe([$weight->id => '25']);
    Http::assertSent(function (Request $request): bool {
        $messages = $request['messages'];

        return $request['response_format'] === ['type' => 'text']
            && str_contains(json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'Вес: 25 кг')
            && str_contains(json_encode($messages, JSON_THROW_ON_ERROR), 'characteristics')
            && ! str_contains(json_encode($messages, JSON_THROW_ON_ERROR), 'input_file');
    });
});

it('uses text response format only for openai-compatible providers', function (): void {
    config()->set('ai.providers.custom-gateway.driver', 'openai-compatible');
    $agent = AnalyzeProductSpecification::make();

    expect($agent->providerOptions(Lab::OpenAICompatible))->toBe(['response_format' => ['type' => 'text']])
        ->and($agent->providerOptions('custom-gateway'))->toBe(['response_format' => ['type' => 'text']])
        ->and($agent->providerOptions(Lab::Anthropic))->toBe([]);
});

it('rejects invalid AI response structures', function (string $content): void {
    config()->set('ai.default', 'openai-compatible');
    config()->set('ai.providers.openai-compatible', [
        'driver' => 'openai-compatible',
        'url' => 'https://ai.example.test/v1',
        'models' => ['text' => ['default' => 'test-model']],
    ]);
    $category = Category::query()->create(['title' => 'Equipment', 'path' => '', 'depth' => 0]);
    $weight = Characteristic::query()->create(['title' => 'Weight', 'type' => CharacteristicType::Integer->value]);
    $category->characteristics()->attach($weight);
    $file = UploadedFile::fake()->createWithContent('specification.txt', 'Weight: 25');
    Http::preventStrayRequests();
    Http::fake([
        'https://ai.example.test/v1/chat/completions' => Http::response([
            'model' => 'test-model',
            'choices' => [['finish_reason' => 'stop', 'message' => ['role' => 'assistant', 'content' => $content]]],
        ]),
    ]);

    expect(fn () => app(ProductSpecificationAnalyzer::class)->analyze($file, $category->id))
        ->toThrow(AiException::class, 'неверном формате');
})->with([
    'not json' => 'not JSON',
    'missing characteristics' => '{}',
    'wrong characteristics type' => '{"characteristics":"invalid"}',
    'missing values' => '{"characteristics":[{"id":123}]}',
    'non-string value' => '{"characteristics":[{"id":123,"values":[25]}]}',
]);

it('rejects unsupported file content before sending it to AI', function (): void {
    $category = Category::query()->create(['title' => 'Equipment', 'path' => '', 'depth' => 0]);
    $weight = Characteristic::query()->create(['title' => 'Weight', 'type' => CharacteristicType::Integer->value]);
    $category->characteristics()->attach($weight);
    $file = UploadedFile::fake()->create('specification.pdf', 5, 'application/x-msdownload');
    AnalyzeProductSpecification::fake()->preventStrayPrompts();

    expect(fn () => app(ProductSpecificationAnalyzer::class)->analyze($file, $category->id))
        ->toThrow(ValidationException::class);
});

it('keeps analyzed values in the form until the user saves the product', function (): void {
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
    Role::findOrCreate('Super Admin', 'web');
    $user = User::factory()->create();
    $user->assignRole('Super Admin');
    $this->actingAs($user);

    $category = Category::query()->create(['title' => 'Equipment', 'path' => '', 'depth' => 0]);
    $weight = Characteristic::query()->create(['title' => 'Weight', 'type' => CharacteristicType::Integer->value]);
    $category->characteristics()->attach($weight);
    Storage::fake('local');
    $file = UploadedFile::fake()->createWithContent('specification.txt', 'Weight: 25');
    AnalyzeProductSpecification::fake(function (string $prompt, Collection $attachments) use (
        $weight,
    ): array {
        expect($prompt)->toContain('Weight: 25');
        expect($attachments)->toBeEmpty();

        return ['characteristics' => [['id' => $weight->id, 'values' => ['25']]]];
    });

    $component = Livewire::test(CreateProduct::class)
        ->fillForm([
            'title' => 'Test equipment',
            'category_id' => $category->id,
            'in_stock' => true,
            'is_active' => true,
        ])
        ->set('data.ai-characteristics', $file)
        ->assertSet("data.characteristic_values.{$weight->id}", '25')
        ->assertSet('data.ai-characteristics', [])
        ->assertNotified();

    $this->assertDatabaseCount('products', 0);
    $this->assertDatabaseCount('product_characteristic_values', 0);
    expect(Storage::disk('local')->allFiles('livewire-tmp'))->toBeEmpty();

    $component->call('create')->assertHasNoFormErrors();

    $this->assertDatabaseHas('product_characteristic_values', [
        'characteristic_id' => $weight->id,
        'value_int' => 25,
    ]);
});

it('deletes the uploaded document when text extraction fails without changing form values', function (): void {
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
    Role::findOrCreate('Super Admin', 'web');
    $user = User::factory()->create();
    $user->assignRole('Super Admin');
    $this->actingAs($user);

    $category = Category::query()->create(['title' => 'Equipment', 'path' => '', 'depth' => 0]);
    $weight = Characteristic::query()->create(['title' => 'Weight', 'type' => CharacteristicType::Integer->value]);
    $category->characteristics()->attach($weight);
    Storage::fake('local');
    AnalyzeProductSpecification::fake()->preventStrayPrompts();
    $file = UploadedFile::fake()->createWithContent('specification.txt', " \n");

    Livewire::test(CreateProduct::class)
        ->fillForm(['category_id' => $category->id, "characteristic_values.{$weight->id}" => '10'])
        ->set('data.ai-characteristics', $file)
        ->assertSet("data.characteristic_values.{$weight->id}", '10')
        ->assertSet('data.ai-characteristics', [])
        ->assertNotified();

    expect(Storage::disk('local')->allFiles('livewire-tmp'))->toBeEmpty();
    $this->assertDatabaseCount('product_characteristic_values', 0);
});
