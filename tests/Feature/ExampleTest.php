<?php

test('returns a successful response', function (): void {
    $response = $this->get(route('filament.admin.auth.login'));

    $response->assertOk();
});
