<?php

it('resolves Filament Guardian labels in Russian', function (): void {
    $this->app->setLocale('ru');

    expect(__('filament-guardian::filament-guardian.roles.search.label'))
        ->toBe('Поиск');
});
