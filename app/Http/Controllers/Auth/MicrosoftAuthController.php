<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\Audit;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MicrosoftAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        if ($this->isMocked()) {
            return $this->mockLogin($request);
        }

        if (! $this->isConfigured()) {
            return $this->deny('SSO sin configurar: faltan variables AZURE_*.', __('Microsoft sign-in is not configured.'));
        }

        session(['azure_oauth_state' => $state = Str::random(40)]);

        $query = http_build_query([
            'client_id' => config('services.azure.client_id'),
            'response_type' => 'code',
            'redirect_uri' => config('services.azure.redirect'),
            'response_mode' => 'query',
            'scope' => 'openid profile email User.Read',
            'state' => $state,
        ]);

        return redirect()->away($this->endpoint('authorize')."?{$query}");
    }

    public function callback(Request $request): RedirectResponse
    {
        $savedState = session()->pull('azure_oauth_state');

        if (! $savedState || $savedState !== $request->query('state')) {
            return $this->deny('Estado OAuth inválido o expirado.', __('Your sign-in session expired. Please try again.'));
        }

        if ($request->has('error')) {
            return $this->deny('Error devuelto por Microsoft: '.Str::limit((string) $request->query('error_description', $request->query('error')), 500));
        }

        try {
            $token = Http::asForm()->timeout(10)->post($this->endpoint('token'), [
                'client_id' => config('services.azure.client_id'),
                'client_secret' => config('services.azure.client_secret'),
                'grant_type' => 'authorization_code',
                'code' => $request->query('code'),
                'redirect_uri' => config('services.azure.redirect'),
            ]);

            if ($token->failed()) {
                return $this->deny('Fallo al intercambiar el código OAuth con Microsoft.');
            }

            $profile = Http::withToken($token->json('access_token'))->timeout(10)->get('https://graph.microsoft.com/v1.0/me');
        } catch (ConnectionException) {
            return $this->deny('Microsoft no respondió a tiempo.', __('Microsoft sign-in is not available right now. Please try again.'));
        }
        $email = Str::lower((string) ($profile->json('mail') ?? $profile->json('userPrincipalName')));
        $azureId = $profile->json('id');

        if ($profile->failed() || blank($email) || blank($azureId)) {
            return $this->deny('Fallo al obtener el perfil desde Microsoft Graph.');
        }

        return $this->authenticate($request, $email, $azureId);
    }

    /**
     * Inicia sesión sin contactar a Microsoft. Sin AZURE_MOCK_EMAIL usa el primer usuario interno activo.
     */
    private function mockLogin(Request $request): RedirectResponse
    {
        $email = config('services.azure.mock_email')
            ?: User::where('is_internal', true)->where('active', true)->value('email');

        return $this->authenticate($request, Str::lower((string) $email));
    }

    /**
     * Un $azureId nulo (mock) no valida ni vincula el identificador de Microsoft.
     */
    private function authenticate(Request $request, string $email, ?string $azureId = null): RedirectResponse
    {
        $user = User::findByEmail($email);

        $reason = match (true) {
            ! $user => 'correo no pre-registrado',
            ! $user->is_internal => 'usuario no interno',
            ! $user->active => 'usuario inactivo',
            $azureId && filled($user->azure_id) && $user->azure_id !== $azureId => 'identificador de Microsoft distinto al vinculado',
            default => null,
        };

        if ($reason) {
            return $this->deny("Intento SSO con {$reason}: {$email}");
        }

        if ($azureId) {
            $user->update(['azure_id' => $azureId, 'sso_provider' => 'microsoft']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        Audit::log('login_sso_exitoso', 'auth', 'Inicio de sesión SSO '.($azureId ? '' : 'simulado ')."exitoso: {$user->email}");

        return redirect($user->homePath());
    }

    private function isMocked(): bool
    {
        return config('services.azure.mock') && app()->environment(['local', 'testing']);
    }

    private function isConfigured(): bool
    {
        return collect(['client_id', 'client_secret', 'redirect', 'tenant'])
            ->every(fn (string $key): bool => filled(config("services.azure.{$key}")));
    }

    private function endpoint(string $action): string
    {
        return 'https://login.microsoftonline.com/'.config('services.azure.tenant')."/oauth2/v2.0/{$action}";
    }

    private function deny(string $reason, ?string $message = null): RedirectResponse
    {
        Audit::log('login_sso_denegado', 'auth', $reason);

        return redirect()->route('login')->with('error', $message ?? __('Access denied.'));
    }
}
