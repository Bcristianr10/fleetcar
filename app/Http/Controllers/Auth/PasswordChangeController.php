<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\Audit;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordChangeController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        return $request->user()->must_change_password ? view('auth.change-password') : redirect($request->user()->homePath());
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], attributes: ['current_password' => __('Current password'), 'password' => __('New password')]);

        if (Hash::check($data['password'], $request->user()->password)) {
            throw ValidationException::withMessages(['password' => __('The new password must be different from the current one.')]);
        }

        $request->user()->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        $request->session()->regenerate();
        Audit::log('password_changed', 'auth', "Contraseña definida por el usuario: {$request->user()->email}");

        return redirect($request->user()->homePath())->with('success', __('Password updated.'));
    }
}
