<?php

namespace App\Services\Crm;

use App\Models\User;
use Illuminate\Support\Str;

class CrmUserSynchronizer
{
    /**
     * Создаёт пользователя CRM или обновляет его профиль, сохраняя локальные права и статус.
     *
     * @param  array{id: int, name: string, email: string, phone?: string|null, avatar?: string|null}  $identity  Подтверждённые данные пользователя.
     */
    public function synchronize(array $identity): User
    {
        $user = User::query()
            ->where('joomla_user_id', $identity['id'])
            ->first()
             ?? User::query()->where('email', $identity['email'])->first();

        $attributes = [
            'joomla_user_id' => $identity['id'],
            'name' => $identity['name'],
            'email' => $identity['email'],
            'phone' => $identity['phone'] ?? null,
            'avatar' => $identity['avatar'] ?? null,
        ];

        if ($user === null) {
            return User::query()->create([
                ...$attributes,
                'password' => Str::random(64),
            ]);
        }

        $user->fill($attributes);
        $user->save();

        return $user;
    }
}
