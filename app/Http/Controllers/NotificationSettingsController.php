<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\SiteSetting;
use Illuminate\Http\Request;

class NotificationSettingsController extends Controller
{
    public function index()
    {
        if (auth()->user()->role !== 3) {
            abort(403);
        }

        $settings = [
            'ntfy_enabled' => filter_var(SiteSetting::val('ntfy_enabled', config('services.ntfy.enabled', false)), FILTER_VALIDATE_BOOLEAN),
            'ntfy_channel' => SiteSetting::val('ntfy_channel', config('services.ntfy.channel', '')),
        ];

        $nav_active = 'notifications';

        return view('administration.notifications.index', compact('settings', 'nav_active'));
    }

    public function update(Request $request)
    {
        if (auth()->user()->role !== 3) {
            abort(403);
        }

        $validated = $request->validate([
            'ntfy_channel' => 'nullable|string|max:255',
        ]);

        $enabled = $request->has('ntfy_enabled');

        SiteSetting::put('ntfy_enabled', $enabled ? '1' : '0', 'boolean', null, auth()->id());
        SiteSetting::put('ntfy_channel', $validated['ntfy_channel'] ?? '', 'text', null, auth()->id());

        return redirect()->back()->with('success', 'Notification settings updated.');
    }
}
