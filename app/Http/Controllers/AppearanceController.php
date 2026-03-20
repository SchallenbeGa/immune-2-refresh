<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\SiteSetting;
use Illuminate\Http\Request;

class AppearanceController extends Controller
{
    public function index()
    {
        $settings = [
            'primary_color' => SiteSetting::val('branding_primary_color', '#007bff'), // Default Bootstrap Primary
            'font' => SiteSetting::val('branding_font', 'Inter'),
            'theme_base' => SiteSetting::val('theme_base', 'v0'),
        ];

        $fonts = [
            'Inter' => 'Inter (Modern)',
            'Roboto' => 'Roboto (Clean)',
            'Open Sans' => 'Open Sans (Neutral)',
            'Playfair Display' => 'Playfair Display (Elegant)',
            'Courier Prime' => 'Courier Prime (Monospace)',
        ];

        $themes = [
            'v0' => 'Classic (V0)',
            'v1' => 'Modern (V1)',
            'v2' => 'Playful (V2)',
        ];

        $nav_active = 'appearance';

        return view('administration.appearance.index', compact('settings', 'fonts', 'themes', 'nav_active'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'branding_primary_color' => 'required|string|max:7', // Hex code
            'branding_font' => 'required|string',
            'theme_base' => 'required|string|in:v0,v1,v2',
        ]);

        SiteSetting::set('branding_primary_color', $request->branding_primary_color, 'string', null, auth()->id());
        SiteSetting::set('branding_font', $request->branding_font, 'string', null, auth()->id());
        SiteSetting::set('theme_base', $request->theme_base, 'string', null, auth()->id());

        return redirect()->back()->with('success', 'Appearance settings updated.');
    }
}
