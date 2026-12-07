<?php

namespace App\Http\Controllers;

use App\Enums\LocaleEnum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'locale' => ['required', Rule::enum(LocaleEnum::class)],
        ], attributes: ['name' => __('Name'), 'locale' => __('Language')]);

        $request->user()->update($data);
        app()->setLocale($data['locale']);

        return to_route('profile.edit')->with('success', __('Saved successfully.'));
    }
}
