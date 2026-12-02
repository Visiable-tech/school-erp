<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $credentials['status'] = 1;

        if (Auth::attempt($credentials, $request->boolean('remember'))) {

            $request->session()->regenerate();

            [$landing] = \App\Support\ModuleLanding::resolve(Auth::user());
            if (Auth::user()->hasAnyRole(['Admin', 'Super Admin'])) {
                return redirect()->intended(route('dashboard'));
            }
            $request->session()->forget('url.intended');
            return redirect()->route($landing);
        }

        return back()
            ->withErrors([
                'email' => 'Invalid email/password or account is inactive.',
            ])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}