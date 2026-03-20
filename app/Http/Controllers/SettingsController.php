<?php

namespace App\Http\Controllers;

class SettingsController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        return view('settings.index', [
            'navbar_active' => 'settings',
            'user' => $user,
            'page_title' => text('settings_page_title', 'settings —'),
        ]);
    }
}
