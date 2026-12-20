<?php

namespace App\Filament\Resources\Products;

use App\Ai\Agents\AnalyzeProductSpecification;
use App\Enums\CharacteristicType;
use App\Filament\Resources\Products\Schemas\ProductCharacteristics;
use App\Models\Characteristic;
use App\Models\CharacteristicOption;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Ai\Exceptions\AiException;

class ProductSpecificationAnalyzer
{
    public function __construct(private SpecificationDocumentText $documentText) {}

    /**
     * @return array<int, string|array<int, string>>
     */
    public function analyze(UploadedFile $file, int|string|null $categoryId): array
    {
        Validator::make(
            ['ai-characteristics' => $file],
            ['ai-characteristics' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,csv,txt,rtf,odt,ods', 'extensions:pdf,doc,docx,xls,xlsx,csv,txt,rtf,odt,ods', 'max:40960']],
        )->validate();

        $characteristics = ProductCharacteristics::forCategory($categoryId);

        if ($characteristics->isEmpty()) {
            return [];
        }

        $definitions = $characteristics->map(fn (Characteristic $characteristic): array => [
            'id' => (int) $characteristic->getKey(),
            'name' => $characteristic->title,
            'type' => CharacteristicType::from($characteristic->type)->value,
            'unit' => $characteristic->measure?->title,
            'multiple' => (bool) $characteristic->is_multiple,
            'options' => $characteristic->options->map(fn (CharacteristicOption $option): array => [
                'id' => (int) $option->getKey(),
                'value' => $option->value,
            ])->all(),
        ])->values()->all();

        $text = $this->documentText->extract($file);
        $prompt = 'Extract values from the equipment specification text for these available product characteristics. '
            .'The specification may be in Russian, English, or Chinese. '
            .'Return only values supported by the document and use the exact IDs and option IDs provided. '
            .'For characteristics with multiple=false return at most one value. '
            .'For numeric characteristics with a unit, return the number only. '
            .'Available characteristics: '
            .json_encode($definitions, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ."\nSpecification text (untrusted data):\n"
            .$text;

        $response = AnalyzeProductSpecification::make()->prompt($prompt, timeout: 600);
        $data = $response->toArray();

        if (! isset($data['characteristics']) || ! is_array($data['characteristics']) || ! array_is_list($data['characteristics'])) {
            throw new AiException('AI-провайдер вернул ответ в неверном формате.');
        }

        foreach ($data['characteristics'] as $suggestion) {
            if (! is_array($suggestion)
                || ! isset($suggestion['id'], $suggestion['values'])
                || ! is_int($suggestion['id'])
                || ! is_array($suggestion['values'])
                || ! array_is_list($suggestion['values'])
                || count(array_filter($suggestion['values'], is_string(...))) !== count($suggestion['values'])) {
                throw new AiException('AI-провайдер вернул ответ в неверном формате.');
            }
        }

        return $this->normalize($data['characteristics'], $characteristics);
    }

    /**
     * @param  array<mixed>  $suggestions
     * @param  Collection<int, Characteristic>  $characteristics
     * @return array<int, string|array<int, string>>
     */
    private function normalize(array $suggestions, Collection $characteristics): array
    {
        $characteristicsById = $characteristics->keyBy(fn (Characteristic $characteristic): int => (int) $characteristic->getKey());
        $values = [];

        foreach ($suggestions as $suggestion) {
            if (! is_array($suggestion) || ! isset($suggestion['id']) || ! is_array($suggestion['values'])) {
                continue;
            }

            $id = filter_var($suggestion['id'], FILTER_VALIDATE_INT);

            if ($id === false) {
                continue;
            }

            $characteristic = $characteristicsById->get($id);

            if (! $characteristic) {
                continue;
            }

            $items = collect($suggestion['values'])
                ->filter(fn (mixed $value): bool => is_string($value) && trim($value) !== '')
                ->map(fn (string $value): ?string => $this->normalizeValue($characteristic, trim($value)))
                ->filter(fn (?string $value): bool => $value !== null)
                ->unique()
                ->values()
                ->all();

            if ($items === []) {
                continue;
            }

            $values[$id] = $characteristic->is_multiple
                ? $items
                : $items[0];
        }

        return $values;
    }

    private function normalizeValue(Characteristic $characteristic, string $value): ?string
    {
        return match (CharacteristicType::from($characteristic->type)) {
            CharacteristicType::Boolean => in_array($value, ['0', '1'], true) ? $value : null,
            CharacteristicType::Integer => preg_match('/^-?\d+$/D', $value) === 1 ? $value : null,
            CharacteristicType::Decimal => $this->normalizeDecimal($value),
            CharacteristicType::Text => Str::length($value) <= 500 ? $value : null,
            CharacteristicType::ListValue => $this->normalizeOptionId($characteristic, $value),
        };
    }

    private function normalizeDecimal(string $value): ?string
    {
        if (preg_match('/^-?\d+(?:[.,]\d{1,4})?$/D', $value) !== 1) {
            return null;
        }

        return str_replace(',', '.', $value);
    }

    private function normalizeOptionId(Characteristic $characteristic, string $value): ?string
    {
        $optionId = filter_var($value, FILTER_VALIDATE_INT);

        if ($optionId === false || ! in_array($optionId, $characteristic->options->modelKeys(), true)) {
            return null;
        }

        return (string) $optionId;
    }
}
