<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ProductVariantStatus: string implements HasLabel
{
    case InStock = 'in_stock';
    case OutOfStock = 'out_of_stock';
    case OnOrder = 'on_order';

    public function getLabel(): string
    {
        return match ($this) {
            self::InStock => 'В наличии',
            self::OutOfStock => 'Нет в наличии',
            self::OnOrder => 'Под заказ',
        };
    }
}
