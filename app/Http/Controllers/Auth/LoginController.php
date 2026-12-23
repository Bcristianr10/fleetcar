<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\Audit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function login(): View
    {
        return view('auth.login');
    }

    public function authenticate(LoginRequest $request): RedirectResponse
    {
        ['login' => $login, 'password' => $password] = $request->validated();
        $user = User::findByLogin($login);

        if (! $user || ! Auth::attempt(['email' => $user->email, 'password' => $password, 'active' => true])) {
            Audit::log('login_failed', 'auth', "Intento de inicio de sesión fallido para: {$login}");

            return back()->withInput($request->only('login'))->with('error', __('Incorrect credentials.'));
        }

        $request->session()->regenerate();
        Audit::log('login', 'auth', "Inicio de sesión exitoso: {$user->email}");

        return redirect($user->must_change_password ? route('password.change') : $user->homePath());
    }

    public function logout(Request $request): RedirectResponse
    {
        // Un teléfono compartido no sigue recibiendo los avisos de quien salió.
        if ($endpoint = $request->session()->get('push_endpoint')) {
            $request->user()?->pushSubscriptions()->where('endpoint_hash', $endpoint)->delete();
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
