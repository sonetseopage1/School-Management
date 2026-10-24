<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        $role = in_array($request->query('role'), User::ROLES) ? $request->query('role') : null;

        return view('auth.login', ['role' => $role]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $credentials = [$field => $data['login'], 'password' => $data['password'], 'is_active' => true];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withInput($request->only('login'))
                ->withErrors(['login' => __('These credentials do not match our records.')]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('app.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $locale = $request->session()->get('locale');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if ($locale) {
            $request->session()->put('locale', $locale);
        }

        return redirect()->route('home');
    }
}
