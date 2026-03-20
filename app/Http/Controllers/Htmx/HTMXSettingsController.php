<?php

namespace App\Http\Controllers\HTMX;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingUpdateRequest;
use App\Support\Helpers;

class HTMXSettingsController extends Controller
{
    public function index()
    {
        if (auth()->guest()) {
            return Helpers::redirectToSignIn();
        }

        $user = auth()->user();

        return view('settings.partials.index', ['user' => $user])
            .view('components.navbar', ['navbar_active' => 'settings'])
            .view('components.htmx.head', [
                'page_title' => text('setting_page_title', 'Settings —'),
            ]);
    }

    public function update(SettingUpdateRequest $request)
    {
        if (auth()->guest()) {
            return Helpers::redirectToSignIn();
        }

        $validated = $request->safe()->all();

        $data = [
            'image' => $validated['image'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'bio' => $validated['bio'],
        ];

        if ($validated['password']) {
            $data['password'] = bcrypt($validated['password']);
        }

        $user = tap(auth()->user())->update($data);

        $preferences = $user->preferences ?? [];
        if (isset($validated['theme'])) {
            $preferences['theme'] = $validated['theme'];
        }
        if (isset($validated['font_size'])) {
            $preferences['font_size'] = $validated['font_size'];
        }

        $user->update(['preferences' => $preferences]);

        return view('settings.partials.form', [
            'message' => text('success_update_msg'),
            'user' => $user,
            'oob_swap' => true,
        ])
        .view('components.navbar', ['navbar_active' => 'settings']);
    }
}
