<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\CharacteristicType;
use App\Models\Category;
use App\Models\CategoryCharacteristic;
use App\Models\Characteristic;
use App\Models\ProductVariant;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;

class VariantCharacteristics
{
    /** @return Collection<int, Characteristic> */
    public static function forCategory(int|string|null $categoryId): Collection
    {
        $category = Category::query()->find($categoryId);

        if (! $category) {
            return new Collection;
        }

        return $category->characteristics()
            ->wherePivot('is_variant', true)
            ->with(['measure', 'options' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
            ->orderBy('characteristics.sort_order')
            ->orderBy('characteristics.id')
            ->get();
    }

    /** @return array<int, Component> */
    public static function fields(int|string|null $categoryId): array
    {
        return self::forCategory($categoryId)->map(function (Characteristic $characteristic) {
            $id = $characteristic->getKey();
            $pivot = $characteristic->getRelation('pivot');
            if (! $pivot instanceof CategoryCharacteristic) {
                throw new \LogicException('Отсутствуют настройки характеристики категории.');
            }
            $required = (bool) $pivot->is_required;
            $multiple = (bool) $characteristic->is_multiple;
            $type = CharacteristicType::from($characteristic->type);
            $path = "characteristic_values.{$id}";
            $label = $characteristic->title.($characteristic->measure ? ' ('.$characteristic->measure->title.')' : '');

            if ($type === CharacteristicType::ListValue) {
                $options = $characteristic->options->pluck('value', 'id');
                $field = Select::make($path)
                    ->label($characteristic->title)
                    ->options($options)
                    ->multiple($multiple)
                    ->inlineLabel()
                    ->required($required);

                return $multiple
                    ? $field->nestedRecursiveRules([Rule::in($options->keys()->all()), 'distinct'])
                    : $field->in($options->keys()->all());
            }

            $field = match ($type) {
                CharacteristicType::Boolean => Select::make($multiple ? 'value' : $path)
                    ->options(['0' => 'Нет', '1' => 'Да'])
                    ->in(['0', '1']),
                CharacteristicType::Integer => TextInput::make($multiple ? 'value' : $path)
                    ->integer(),
                CharacteristicType::Decimal => TextInput::make($multiple ? 'value' : $path)
                    ->numeric()
                    ->rules(['decimal:0,4']),
                CharacteristicType::Text => TextInput::make($multiple ? 'value' : $path)
                    ->maxLength(500),
            };

            if ($multiple) {
                return Repeater::make($path)
                    ->label($label)
                    ->simple($field->required())
                    ->defaultItems(0)
                    ->minItems($required ? 1 : 0)
                    ->inlineLabel()
                    ->addActionLabel('Добавить значение');
            }

            return $field
                ->label($label)
                ->inlineLabel()
                ->required($required);
        })->all();
    }

    /** @return array<int, mixed> */
    public static function load(ProductVariant $productVariant): array
    {
        $values = $productVariant->characteristicValues()->get()->groupBy('characteristic_id');
        $result = [];

        foreach (self::forCategory($productVariant->product->category_id) as $characteristic) {
            $rows = $values->get($characteristic->id, collect());
            $type = CharacteristicType::from($characteristic->type);
            $column = self::column($type);
            $items = $rows->pluck($column)->filter(fn ($value) => $value !== null)->values()->all();
            if ($type === CharacteristicType::Boolean) {
                $items = array_map(fn (bool $value): string => $value ? '1' : '0', $items);
            }
            $result[$characteristic->id] = $characteristic->is_multiple ? $items : ($items[0] ?? null);
        }

        return $result;
    }

    /** @param array<int|string, mixed>|null $values */
    public static function hasDiscardedValues(int|string|null $categoryId, ?ProductVariant $productVariant, ?array $values): bool
    {
        $allowedIds = self::forCategory($categoryId)->modelKeys();

        foreach ($values ?? [] as $id => $value) {
            if (! in_array((int) $id, $allowedIds, true) && filled($value)) {
                return true;
            }
        }

        return $productVariant !== null && $productVariant->characteristicValues()
            ->whereNotIn('characteristic_id', $allowedIds)
            ->exists();
    }

    /** @param array<int|string, mixed> $values */
    public static function save(ProductVariant $productVariant, array $values): void
    {
        $characteristics = self::forCategory($productVariant->product->category_id);

        $productVariant->characteristicValues()->whereIn('characteristic_id', $characteristics->modelKeys())->delete();

        foreach ($characteristics as $characteristic) {
            $value = $values[$characteristic->id] ?? null;
            $items = $characteristic->is_multiple ? ($value ?? []) : [$value];
            $column = self::column(CharacteristicType::from($characteristic->type));

            foreach ($items as $item) {
                if ($item === null || $item === '') {
                    continue;
                }

                $productVariant->characteristicValues()->create([
                    'product_id' => $productVariant->product_id,
                    'characteristic_id' => $characteristic->id,
                    $column => $item,
                ]);
            }
        }
    }

    private static function column(CharacteristicType $type): string
    {
        return match ($type) {
            CharacteristicType::Integer => 'value_int',
            CharacteristicType::Decimal => 'value_decimal',
            CharacteristicType::Text => 'value_string',
            CharacteristicType::Boolean => 'value_bool',
            CharacteristicType::ListValue => 'value_option_id',
        };
    }
}
