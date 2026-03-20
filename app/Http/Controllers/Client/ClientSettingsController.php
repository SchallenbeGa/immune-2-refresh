<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\Client;

class ClientSettingsController extends Controller
{
    /**
     * Show the settings page
     */
    public function index()
    {
        $client = Auth::guard('client')->user();
        return view('client.settings', compact('client'));
    }

    /**
     * Update settings
     */
    public function update(Request $request)
    {
        $client = Auth::guard('client')->user();

        $validator = Validator::make($request->all(), [
            'recording_enabled' => 'boolean',
            'sample_rate' => 'required|integer|min:0|max:100',
            'mask_text_inputs' => 'boolean',
            'mask_all_inputs' => 'boolean',
            'block_ips' => 'nullable|string',
            'ignore_classes' => 'nullable|string',
            'capture_network' => 'boolean',
            'recording_devices' => 'array',
            'recording_url_rules' => 'array',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Prepare settings array
        $settings = [
            'recording_enabled' => $request->has('recording_enabled'),
            'sample_rate' => (int) $request->input('sample_rate', 100),
            'mask_text_inputs' => $request->has('mask_text_inputs'),
            'mask_all_inputs' => $request->has('mask_all_inputs'),
            'block_ips' => $request->input('block_ips'),
            'ignore_classes' => $request->input('ignore_classes'),
            'capture_network' => $request->has('capture_network'),
            'recording_devices' => $request->input('recording_devices', ['desktop', 'mobile', 'tablet']),
            // Clean up empty rules
            'recording_url_rules' => array_values(array_filter($request->input('recording_url_rules', []), function ($rule) {
                return !empty($rule['pattern']);
            })),
        ];

        $client->settings = $settings;
        $client->save();

        return redirect()->route('client.settings')->with('success', 'Settings updated successfully.');
    }

    /**
     * Public API to get configuration for the recorder script
     */
    public function getConfig(Request $request)
    {
        $shop = $request->query('shop');

        if (!$shop) {
            return response()->json($this->getDefaultSettings());
        }

        $client = Client::where('shop_domain', $shop)->first();

        if (!$client || !$client->settings) {
            return response()->json($this->getDefaultSettings());
        }

        return response()->json(array_merge($this->getDefaultSettings(), $client->settings));
    }

    private function getDefaultSettings()
    {
        return [
            'recording_enabled' => true,
            'sample_rate' => 100,
            'mask_text_inputs' => false,
            'mask_all_inputs' => false,
            'block_ips' => null,
            'ignore_classes' => null,
            'capture_network' => false,
            'recording_devices' => ['desktop', 'mobile', 'tablet'],
            'recording_url_rules' => [],
        ];
    }
}
