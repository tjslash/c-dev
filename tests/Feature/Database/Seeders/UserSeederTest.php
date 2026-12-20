<?php

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Hash;

it('creates the administrator with a hashed password', function (): void {
    $this->seed(UserSeeder::class);

    $admin = User::query()->where('email', 'admin@email.com')->firstOrFail();

    expect(User::query()->count())->toBe(1)
        ->and($admin->name)->toBe('admin')
        ->and(Hash::info($admin->password)['algoName'])->not->toBe('unknown');
});

it('does not duplicate the administrator or change the password on repeated runs', function (): void {
    $this->seed(UserSeeder::class);
    $admin = User::query()->where('email', 'admin@email.com')->firstOrFail();
    $originalPassword = $admin->password;

    $this->seed(UserSeeder::class);

    expect(User::query()->count())->toBe(1)
        ->and($admin->fresh()->password)->toBe($originalPassword);
});

it('preserves an existing administrator and its password', function (): void {
    $admin = User::factory()->create(['email' => 'admin@email.com']);
    $originalPassword = $admin->password;

    $this->seed(UserSeeder::class);

    expect(User::query()->count())->toBe(1)
        ->and($admin->fresh()->name)->toBe($admin->name)
        ->and($admin->fresh()->password)->toBe($originalPassword);
});
