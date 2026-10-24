<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'name_bn' => 'nullable|string|max:120',
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user->id)],
            'avatar' => 'nullable|image|max:3072',
        ]);
        unset($data['avatar']);
        if ($request->hasFile('avatar')) {
            delete_upload($user->avatar);
            $data['avatar'] = store_upload($request->file('avatar'), 'avatars');
        }
        $user->update($data);

        return back()->with('ok', __('Saved.'));
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:6|confirmed',
        ]);
        $request->user()->update(['password' => $request->input('password')]);

        return back()->with('ok', __('Password changed.'));
    }
}
