<?php

namespace App\Support;

use App\Domains\Publishing\Models\Notebook;

class Helpers
{
    public static function feedNavbarItems(): array
    {
        $navbarItems = [];

        // foreach (Notebook::orderBy('name')->get() as $notebook) {
        //     $navbarItems['notebook_'.$notebook->id] = [
        //         'title' => $notebook->name,
        //         'is_active' => false,
        //         'hx_get_url' => '/htmx/home/notebook-feed/'.$notebook->id,
        //         'hx_push_url' => '/notebook/'.$notebook->slug,
        //     ];
        // }
        // $notebooks = Notebook::where('name', 'recettes')->with([
        //     'sections' => function ($q) {
        //         $q->orderBy('position');
        //     },
        //     'sections.articles' => function ($q) {
        //         $q->orderBy('position');
        //     },
        // ])
        //     ->orderBy('position')
        //     ->get();

        // if ($notebooks->isEmpty() || $notebooks->first()->sections->isEmpty() || $notebooks->first()->sections->first()->articles->isEmpty()) {
        //     // do nothing
        // } else {
        //     $navbarItems['recipe'] = [
        //         'title' => 'Recipes 🌮',
        //         'is_active' => false,
        //         'hx_get_url' => '/htmx/home/recipe-feed',
        //         'hx_push_url' => '/recipe',
        //     ];
        // }
        if (auth()->check()) {
            $navbarItems['personal'] = [
                'title' => text('your_tab'),
                'is_active' => false,
                'hx_get_url' => '/htmx/home/your-feed',
                'hx_push_url' => '/your-feed',
            ];
        }
        $navbarItems['global'] = [
            'title' => text('latest_post_tab'),
            'is_active' => false,
            'hx_get_url' => '/htmx/home/global-feed',
            'hx_push_url' => '/',
        ];
        // $navbarItems['products'] = [
        //     'title' => text('latest_product_tab'),
        //     'is_active' => false,
        //     'hx_get_url' => '/htmx/home/global-product-feed',
        //     'hx_push_url' => '/',
        // ];

        return $navbarItems;
    }

    public static function displayValue($value): string
    {
        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return (string) $value;
    }

    public static function redirectToHome()
    {
        return response()->view('components.redirect', [
            'hx_get' => '/htmx/home',
            'hx_target' => '#app-body',
            'hx_trigger' => 'load',
        ])
            ->withHeaders([
                'HX-Replace-Url' => '/',
                'HX-Reswap' => 'none',
            ]);
    }

    public static function redirectToSignIn()
    {
        return response()->view('components.redirect', [
            'hx_get' => '/htmx/sign-in',
            'hx_target' => '#app-body',
            'hx_trigger' => 'load',
        ])
            ->withHeaders([
                'HX-Push-Url' => '/sign-in',
                'HX-Reswap' => 'none',
            ]);
    }
}
