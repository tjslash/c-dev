<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Crm\CrmAuthenticationException;
use App\Services\Crm\CrmTokenAuthenticator;
use App\Services\Crm\CrmUserSynchronizer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;

class CrmAuthenticationController extends Controller
{
    public function start(Request $request): RedirectResponse
    {
        $authorizationUrl = config('services.crm.authorization_url');
        $clientId = config('services.crm.client_id');
        $callbackUrl = route('auth.crm.callback');

        if (empty($authorizationUrl) || empty($clientId)) {
            Log::error('Не настроен запуск аутентификации через CRM.');

            return $this->redirectToLoginWithError('Вход через CRM временно недоступен.');
        }

        $state = Str::random(64);
        $request->session()->put('crm_sso_state', $state);

        $redirectUrl = Uri::of($authorizationUrl)->withQuery([
            'client_id' => $clientId,
            'redirect_uri' => base64_encode($callbackUrl),
            'response_mode' => 'form_post',
            'state' => $state,
        ])->value();

        return redirect()->away($redirectUrl);
    }

    public function callback(
        Request $request,
        CrmTokenAuthenticator $authenticator,
        CrmUserSynchronizer $synchronizer,
    ): RedirectResponse {
        $validator = Validator::make($request->all(), [
            'token' => ['required', 'string', 'max:4096'],
            'state' => ['required', 'string', 'max:128'],
        ]);

        if ($validator->fails()) {
            return $this->redirectToLoginWithError('CRM вернула неполные данные для входа.');
        }

        $validated = $validator->validated();
        $expectedState = $request->session()->get('crm_sso_state');
        $stateMatches = is_string($expectedState)
            && hash_equals($expectedState, $validated['state']);

        abort_unless($stateMatches, 419, 'Проверка состояния авторизации CRM не пройдена.');

        $request->session()->forget('crm_sso_state');

        try {
            $identity = $authenticator->authenticate($validated['token']);
        } catch (ConnectionException $exception) {
            Log::error('Не удалось подключиться к CRM для проверки токена.', [
                'exception' => $exception::class,
            ]);

            return $this->redirectToLoginWithError('CRM временно недоступна. Повторите попытку позже.');
        } catch (CrmAuthenticationException $exception) {
            Log::error('CRM вернула ошибку при проверке токена.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return $this->redirectToLoginWithError('Не удалось подтвердить вход через CRM.');
        }

        if ($identity === null) {
            return $this->redirectToLoginWithError('Токен CRM недействителен или истёк. Начните вход заново.');
        }

        $user = $synchronizer->synchronize($identity);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('filament.admin.pages.dashboard');
    }

    private function redirectToLoginWithError(string $message): RedirectResponse
    {
        return redirect()
            ->route('filament.admin.auth.login')
            ->with('crm_error', $message);
    }
}
