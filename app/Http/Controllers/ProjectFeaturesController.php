<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\SiteSetting;
use Illuminate\Http\Request;

class ProjectFeaturesController extends Controller
{
    public function index()
    {
        // Default all to true if not set
        $features = [
            'auth' => SiteSetting::val('feature_auth', true),
            'commerce' => SiteSetting::val('feature_commerce', true),
            'blog' => SiteSetting::val('feature_blog', true),
        ];

        $nav_active = 'features';

        return view('administration.features.index', compact('features', 'nav_active'));
    }

    public function update(Request $request)
    {
        if (auth()->user()->role !== 3) {
            abort(403);
        }

        // Checkboxes return 'on' or nothing. We handle this.
        $auth = $request->has('feature_auth');
        $commerce = $request->has('feature_commerce');
        $blog = $request->has('feature_blog');

        SiteSetting::set('feature_auth', $auth, 'boolean', null, auth()->id());
        SiteSetting::set('feature_commerce', $commerce, 'boolean', null, auth()->id());
        SiteSetting::set('feature_blog', $blog, 'boolean', null, auth()->id());

        return redirect()->back()->with('success', 'Project features updated.');
    }
}
