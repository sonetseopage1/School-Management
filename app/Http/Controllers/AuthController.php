<?php

namespace App\Http\Controllers;

use App\Models\DeviceToken;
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
            'role' => 'nullable|in:'.implode(',', User::ROLES),
        ]);

        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $credentials = [$field => $data['login'], 'password' => $data['password'], 'is_active' => true];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withInput($request->only('login'))
                ->withErrors(['login' => __('These credentials do not match our records.')]);
        }

        if ($data['role'] ?? null) {
            $actual = Auth::user()->role;
            if ($actual !== $data['role']) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withInput($request->only('login', 'role'))
                    ->withErrors(['login' => __('This account is not a :role account. Pick the right role.', ['role' => User::roleName($data['role'])])]);
            }
        }

        $request->session()->regenerate();

        return redirect()->intended(route('app.dashboard'));
    }

    public function logout(Request $request)
    {
        if ($request->filled('device_token')) {
            DeviceToken::where('user_id', $request->user()->id)->where('token', $request->input('device_token'))->delete();
        }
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
