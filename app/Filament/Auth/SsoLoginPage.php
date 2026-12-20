<?php

namespace App\Filament\Auth;

use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Filament\Schemas\Schema;

class SsoLoginPage extends Login
{
    public function authenticate(): ?LoginResponse
    {
        abort(404);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('crm')
                ->label('Войти через CRM')
                ->url(route('auth.crm.start'))
                ->button(),
        ];
    }

    public function getTitle(): string
    {
        return 'Вход в каталог';
    }

    public function getHeading(): string
    {
        return 'Вход в каталог';
    }

    public function getSubheading(): string
    {
        $error = session()->get('crm_error');

        if (is_string($error)) {
            return $error;
        }

        return 'Авторизуйтесь с помощью учётной записи CRM.';
    }
}
