@extends('layouts.app')
@section('title', __('Profile'))
@section('content')
    <x-head :title="__('My profile')" />
    <div class="grid gap-5 lg:grid-cols-2">
        <form method="POST" enctype="multipart/form-data" action="{{ route('app.profile.update') }}" class="card space-y-4">
            @csrf @method('PUT')
            <div class="flex items-center gap-4">
                <img data-crop-target src="{{ $user->avatarUrl() }}" class="h-20 w-20 rounded-3xl object-cover" alt="">
                <div><div class="text-lg font-black">{{ $user->displayName() }}</div><span class="badge bg-blue-50 text-brand">{{ $user->roleLabel() }}</span></div>
            </div>
            <x-field name="avatar" type="file" :label="__('Photo')" accept="image/*" data-crop />
            <x-field name="name" :label="__('Name')" :value="$user->name" required />
            <x-field name="name_bn" :label="__('Name (Bangla)')" :value="$user->name_bn" />
            <x-field name="email" type="email" :label="__('Email')" :value="$user->email" />
            <x-field name="phone" :label="__('Phone')" :value="$user->phone" />
            <button class="btn-primary">💾 {{ __('Save') }}</button>
        </form>

        <div class="space-y-5 self-start">
            <form method="POST" action="{{ route('app.profile.password') }}" class="card space-y-4">
                @csrf @method('PUT')
                <h2 class="font-black">🔒 {{ __('Change password') }}</h2>
                <x-field name="current_password" type="password" :label="__('Current password')" required autocomplete="current-password" />
                <x-field name="password" type="password" :label="__('New password')" required autocomplete="new-password" />
                <x-field name="password_confirmation" type="password" :label="__('Confirm new password')" required autocomplete="new-password" />
                <button class="btn-soft">{{ __('Update password') }}</button>
            </form>
            <div class="card">
                <h2 class="font-black">🌐 {{ __('Language') }}</h2>
                <div class="mt-3 flex gap-2">
                    <a href="{{ route('locale', 'bn') }}" class="{{ app()->getLocale() === 'bn' ? 'btn-primary' : 'btn-ghost' }}">বাংলা</a>
                    <a href="{{ route('locale', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'btn-primary' : 'btn-ghost' }}">English</a>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" data-confirm="{{ __('Do you want to log out?') }}" data-confirm-icon="question" data-confirm-yes="{{ __('Logout') }}">@csrf<button class="btn-danger w-full">🚪 {{ __('Logout') }}</button></form>
        </div>
    </div>
@endsection
