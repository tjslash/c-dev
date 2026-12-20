<?php

use App\Filament\Auth\SsoLoginPage;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function (): void {
    config([
        'services.crm.authorization_url' => 'https://crm.example/oauth/authorize',
        'services.crm.token_validation_url' => 'https://crm.example/oauth/introspect',
        'services.crm.client_id' => 'catalog-client',
        'services.crm.client_secret' => 'catalog-secret',
    ]);
});

it('shows only the CRM SSO option on the Filament login page', function (): void {
    $this->get(route('filament.admin.auth.login'))
        ->assertOk()
        ->assertSee('Войти через CRM')
        ->assertSee(route('auth.crm.start'))
        ->assertDontSee('type="password"', false);
});

it('opens CRM authentication through a regular browser navigation', function (): void {
    $response = $this->get(route('filament.admin.auth.login'))->assertOk();
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $links = (new DOMXPath($document))->query('//a[@href="'.route('auth.crm.start').'"]');

    expect($links)->not->toBeFalse()
        ->and($links->length)->toBe(1)
        ->and($links->item(0)->hasAttribute('wire:navigate'))->toBeFalse()
        ->and($links->item(0)->hasAttribute('wire:navigate.hover'))->toBeFalse()
        ->and($links->item(0)->getAttribute('target'))->not->toBe('_blank');
});

it('does not authenticate a user through the disabled password action', function (): void {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'password' => 'secret-password',
    ]);

    Livewire::test(SsoLoginPage::class)
        ->set('data.email', $user->email)
        ->set('data.password', 'secret-password')
        ->call('authenticate')
        ->assertStatus(404);

    $this->assertGuest('web');
});

it('redirects to CRM with a callback URL and a session-bound state', function (): void {
    $response = $this->get(route('auth.crm.start'));
    $query = [];
    parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

    $response->assertRedirect()
        ->assertSessionHas('crm_sso_state', $query['state']);

    expect($query)
        ->toMatchArray([
            'client_id' => 'catalog-client',
            'redirect_uri' => base64_encode(route('auth.crm.callback')),
            'response_mode' => 'form_post',
        ])
        ->and($query['state'])->toBeString()->toHaveLength(64);
});

it('authenticates and synchronizes a user after a valid CRM callback', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://crm.example/oauth/introspect' => Http::response([
            'active' => true,
            'exp' => now()->addHour()->timestamp,
            'user' => [
                'id' => 501,
                'name' => 'Иван Иванов',
                'email' => 'ivan@example.com',
                'phone' => '+79990000000',
                'avatar' => null,
            ],
        ]),
    ]);

    $this->withSession(['crm_sso_state' => 'valid-state'])
        ->post(route('auth.crm.callback'), [
            'token' => 'crm-one-time-token',
            'state' => 'valid-state',
        ])
        ->assertRedirect(route('filament.admin.pages.dashboard'))
        ->assertSessionMissing('crm_sso_state');

    $user = User::query()->where('joomla_user_id', 501)->firstOrFail();

    $this->assertAuthenticatedAs($user, 'web');
    $this->assertDatabaseHas('users', [
        'id' => $user->getKey(),
        'name' => 'Иван Иванов',
        'email' => 'ivan@example.com',
        'phone' => '+79990000000',
    ]);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://crm.example/oauth/introspect'
        && $request->method() === 'POST'
        && $request['token'] === 'crm-one-time-token'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('catalog-client:catalog-secret')));
});

it('rejects a callback with an invalid state before contacting CRM', function (): void {
    Http::preventStrayRequests();
    Http::fake();

    $this->withSession(['crm_sso_state' => 'expected-state'])
        ->post(route('auth.crm.callback'), [
            'token' => 'valid-token',
            'state' => 'unexpected-state',
        ])
        ->assertStatus(419);

    $this->assertDatabaseCount('users', 0);
    Http::assertNothingSent();
});
