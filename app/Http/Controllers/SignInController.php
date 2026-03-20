<?php

namespace App\Http\Controllers;

class SignInController extends Controller
{
    public function index()
    {
        if (auth()->check()) {
            return redirect('/');
        }

        return view('auth.sign-in.index', [
            'navbar_active' => 'sign-in',
            'page_title' => text('signin_page_title', 'Sign In'),
        ]);
    }

    public function logout()
    {
        auth()->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect('/');
    }
}
