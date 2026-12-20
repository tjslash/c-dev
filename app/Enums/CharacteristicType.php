<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CharacteristicType: string implements HasLabel
{
    case Integer = 'int';
    case Decimal = 'decimal';
    case Text = 'string';
    case ListValue = 'list';
    case Boolean = 'bool';

    public function getLabel(): string
    {
        return match ($this) {
            self::Integer => 'Целое число',
            self::Decimal => 'Дробное число',
            self::Text => 'Текст',
            self::ListValue => 'Список',
            self::Boolean => 'Булево значение',
        };
    }
}
