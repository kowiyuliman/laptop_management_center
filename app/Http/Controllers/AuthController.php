<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Auth/Login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => ['nullable', 'string'],
            'email' => ['nullable', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginIdentifier = $request->input('username') ?? $request->input('email');

        if (empty($loginIdentifier)) {
            return back()->withErrors([
                'username' => 'Username tidak boleh kosong.',
            ]);
        }

        // 1. Direct email match
        if (Auth::attempt(['email' => $loginIdentifier, 'password' => $request->password], $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }

        // 2. Convenience matching without @lmc.local (e.g. "superadmin", "itadmin", "auditor")
        if (!str_contains($loginIdentifier, '@')) {
            if (Auth::attempt(['email' => $loginIdentifier . '@lmc.local', 'password' => $request->password], $request->boolean('remember'))) {
                $request->session()->regenerate();
                return redirect()->intended(route('dashboard'));
            }
        }

        // 3. Match by name
        if (Auth::attempt(['name' => $loginIdentifier, 'password' => $request->password], $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'username' => 'Username atau password yang Anda masukkan salah.',
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('username', 'email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
