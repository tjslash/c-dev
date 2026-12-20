<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Documentation extends Page
{
    protected string $view = 'filament.pages.documentation';

    /**
     * The attribute used as the title for each record.
     */
    protected static ?string $recordTitleAttribute = 'title';

    /**
     * The navigation icon for the page.
     */
    protected static string|BackedEnum|null $navigationIcon = Heroicon::BookOpen;

    /**
     * The navigation label for the page.
     */
    protected static ?string $navigationLabel = 'Документация';

    /**
     * The navigation group for the resource.
     */
    protected static string|UnitEnum|null $navigationGroup = 'Настройки';

    protected static ?string $title = 'Техническое задание';

    public static function canAccess(): bool
    {
        return filament()->auth()->user()?->can('View:Documentation') ?? false;
    }
}
