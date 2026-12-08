<?php

namespace App\Http\Controllers;

use App\Enums\ChannelEnum;
use App\Enums\LocaleEnum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'passkeys' => $request->user()->passkeys()->latest()->get(),
            'emailAlerts' => $request->user()->channels()->where(['channel' => ChannelEnum::Email, 'active' => true])->exists(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'locale' => ['required', Rule::enum(LocaleEnum::class)],
        ], attributes: ['name' => __('Name'), 'locale' => __('Language')]);

        $request->user()->update($data);

        // Siempre al correo de la cuenta.
        $request->user()->channels()->where('channel', ChannelEnum::Email)->update(['active' => false]);

        if ($request->boolean('email_alerts')) {
            $request->user()->channels()->updateOrCreate(['channel' => ChannelEnum::Email, 'destination' => $request->user()->email], ['active' => true]);
        }

        app()->setLocale($data['locale']);

        return to_route('profile.edit')->with('success', __('Saved successfully.'));
    }
}
