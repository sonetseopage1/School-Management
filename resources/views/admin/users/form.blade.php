@extends('layouts.app')
@php $editing = $user->exists; @endphp
@section('title', $editing ? __('Edit account') : __('New account'))
@section('content')
    <x-head :title="$editing ? $user->name : __('New').' '.($user->role === 'branch_manager' ? __('Branch Manager') : __(ucfirst($user->role)))" :back="route('app.users.index', ['role' => $user->role])" />

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('app.users.update', $user) : route('app.users.store') }}" class="card max-w-3xl space-y-4">
        @csrf
        @if ($editing) @method('PUT') @else <input type="hidden" name="role" value="{{ $user->role }}"> @endif

        <div class="flex items-center gap-4">
            <img data-crop-target src="{{ $user->avatarUrl() }}" class="h-20 w-20 rounded-3xl object-cover" alt="">
            <x-field name="avatar" type="file" :label="__('Photo')" accept="image/*" data-crop class="flex-1" />
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            @if ($user->role !== 'admin')
                @include('partials.branch-field', ['selected' => $user->branch_id])
            @endif
            <x-field name="name" :label="__('Name')" :value="$user->name" required />
            <x-field name="name_bn" :label="__('Name (Bangla)')" :value="$user->name_bn" />
            <x-field name="email" type="email" :label="__('Email')" :value="$user->email" />
            <x-field name="phone" :label="__('Phone')" :value="$user->phone" />
            <x-field name="password" type="password" :label="$editing ? __('New password (leave blank to keep)') : __('Password')" :required="! $editing" autocomplete="new-password" />
            <label class="flex items-center gap-2 self-end pb-3 text-sm font-bold"><input type="checkbox" name="is_active" value="1" class="h-5 w-5 rounded" @checked(old('is_active', $user->is_active))> {{ __('Account active') }}</label>
        </div>

        @if ($user->role === 'teacher')
            <hr class="border-slate-100">
            <h2 class="font-black">👩‍🏫 {{ __('Public teacher profile') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="designation" :label="__('Position / Designation')" :value="$profile->designation" placeholder="Head Teacher" />
                <x-field name="designation_bn" :label="__('Position (Bangla)')" :value="$profile->designation_bn" />
                <x-field name="qualification" :label="__('Qualification')" :value="$profile->qualification" placeholder="M.Ed." />
                <x-field name="qualification_bn" :label="__('Qualification (Bangla)')" :value="$profile->qualification_bn" />
                <x-field name="specialty" :label="__('Subject / Specialty')" :value="$profile->specialty" />
                <x-field name="specialty_bn" :label="__('Specialty (Bangla)')" :value="$profile->specialty_bn" />
                <x-field name="experience_years" type="number" min="0" :label="__('Years of experience')" :value="$profile->experience_years" />
                <x-field name="sort_order" type="number" min="0" :label="__('Display order')" :value="$profile->sort_order" />
                <x-field name="bio" type="textarea" :label="__('Short bio')" :value="$profile->bio" class="sm:col-span-2" />
                <x-field name="bio_bn" type="textarea" :label="__('Short bio (Bangla)')" :value="$profile->bio_bn" class="sm:col-span-2" />
                <label class="flex items-center gap-2 text-sm font-bold"><input type="checkbox" name="show_public" value="1" class="h-5 w-5 rounded" @checked(old('show_public', $profile->show_public))> {{ __('Show on the public Teachers page') }}</label>
            </div>
        @endif

        <div class="flex gap-2 pt-2">
            <button class="btn-primary">💾 {{ __('Save') }}</button>
            <a href="{{ route('app.users.index', ['role' => $user->role]) }}" class="btn-ghost">{{ __('Cancel') }}</a>
        </div>
    </form>
@endsection
