<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\SiteSetting;
use Illuminate\Http\Request;

class SeoController extends Controller
{
    public function index()
    {
        $seo = [
            'site_name' => SiteSetting::val('site_name', 'My Website'),
            'site_description' => SiteSetting::val('site_description', 'A wonderful website built with Zero Code.'),
            'site_keywords' => SiteSetting::val('site_keywords', 'website, builder, zero code'),
            'social_image' => SiteSetting::val('social_image', ''),
        ];

        $nav_active = 'seo';

        return view('administration.seo.index', compact('seo', 'nav_active'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'site_name' => 'required|string|max:255',
            'site_description' => 'nullable|string|max:500',
            'site_keywords' => 'nullable|string|max:255',
            'social_image' => 'nullable|string|max:255',
        ]);

        SiteSetting::put('site_name', $request->site_name, 'string', null, auth()->id());
        SiteSetting::put('site_description', $request->site_description, 'string', null, auth()->id());
        SiteSetting::put('site_keywords', $request->site_keywords, 'string', null, auth()->id());
        SiteSetting::put('social_image', $request->social_image, 'string', null, auth()->id());

        return redirect()->back()->with('success', 'SEO settings updated successfully.');
    }
}
