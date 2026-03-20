<?php

namespace App\Http\Controllers;

class SignUpController extends Controller
{
    public function index()
    {
        return view('auth.sign-up.index', [
            'navbar_active' => 'sign-up',
            'page_title' => text('signup_page_title', 'Sign Up'),
        ]);
    }

    public function signUp()
    {
    }
}
