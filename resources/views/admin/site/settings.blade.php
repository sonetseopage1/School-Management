@extends('layouts.app')
@section('title', __('School Settings'))
@section('content')
    <x-head :title="__('School Settings')" :sub="__('Name, logo and contact details used across the website and portal.')">
        <a href="{{ route('home') }}" target="_blank" class="btn-ghost">{{ __('View on website') }} ↗</a>
    </x-head>

    <form method="POST" enctype="multipart/form-data" action="{{ route('app.site.settings.update') }}" class="space-y-5">
        @csrf @method('PUT')

        <div class="card grid gap-3 sm:grid-cols-2">
            <h2 class="font-black sm:col-span-2">{{ __('Logo') }}</h2>
            <div class="flex items-center gap-4 sm:col-span-2">
                <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-brand">
                    <x-school-logo class="h-16 w-16 rounded-full bg-white p-1"><x-crest class="h-16 w-16" /></x-school-logo>
                </span>
                <x-field name="logo" type="file" :label="__('Upload logo')" accept="image/png,image/jpeg,image/webp" :hint="__('Square PNG, JPG or WebP, 512 × 512 pixels is best, up to 2 MB.')" class="grow" />
            </div>
            @if (config('school.logo'))
                <label class="flex items-center gap-2 text-sm font-semibold text-slate-600 sm:col-span-2"><input type="checkbox" name="remove_logo" value="1" class="h-4 w-4"> {{ __('Go back to the default logo') }}</label>
            @endif
        </div>

        <div class="card grid gap-3 sm:grid-cols-2">
            <h2 class="font-black sm:col-span-2">{{ __('Name') }}</h2>
            <x-field name="name" :label="__('School name')" :value="config('school.name')" required />
            <x-field name="name_bn" :label="__('School name (Bangla)')" :value="config('school.name_bn')" required />
            <x-field name="short_name" :label="__('Short name')" :value="config('school.short_name')" :hint="__('Shown in the portal sidebar and on the phone app icon.')" required />
            <x-field name="tagline" :label="__('Tagline')" :value="config('school.tagline')" />
            <x-field name="motto" :label="__('Motto')" :value="config('school.motto')" />
        </div>

        <div class="card grid gap-3 sm:grid-cols-2">
            <h2 class="font-black sm:col-span-2">{{ __('Contact') }}</h2>
            <x-field name="phone" :label="__('Phone')" :value="config('school.phone')" />
            <x-field name="email" type="email" :label="__('Email address')" :value="config('school.email')" />
            <x-field name="address" :label="__('Address')" :value="config('school.address')" />
            <x-field name="address_bn" :label="__('Address (Bangla)')" :value="config('school.address_bn')" />
            @foreach (\App\Models\SchoolSetting::SOCIAL as $network)
                <x-field :name="$network" type="url" :label="ucfirst($network)" :value="config('school.social.'.$network) === '#' ? '' : config('school.social.'.$network)" placeholder="https://" />
            @endforeach
        </div>

        <button class="btn-primary">{{ __('Save') }}</button>
    </form>
@endsection
