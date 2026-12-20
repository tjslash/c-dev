<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Http\Request;

it('shares the application name and authenticated user', function (): void {
    $user = User::factory()->create();
    $request = Request::create('/');
    $request->setUserResolver(fn (): User => $user);

    $shared = app(HandleInertiaRequests::class)->share($request);

    expect($shared['name'])->toBe(config('app.name'))
        ->and($shared['auth']['user'])->toBe($user);
});

it('shares a null user for guests', function (): void {
    $request = Request::create('/');

    $shared = app(HandleInertiaRequests::class)->share($request);

    expect($shared['auth']['user'])->toBeNull();
});
