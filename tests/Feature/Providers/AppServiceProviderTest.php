<?php

use App\Providers\AppServiceProvider;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

it('uses immutable dates and the production password policy', function (): void {
    expect(Date::now())->toBeInstanceOf(CarbonImmutable::class);

    $this->app->detectEnvironment(fn (): string => 'production');
    (new AppServiceProvider(app()))->boot();

    $validator = Validator::make(
        ['password' => 'Longpass10!'],
        ['password' => Password::default()],
    );

    expect($validator->fails())->toBeTrue();
});
