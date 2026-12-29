@extends('layouts.app')
@php $editing = $branch->exists; @endphp
@section('title', $editing ? __('Edit branch') : __('Add branch'))
@section('content')
    <x-head :title="$editing ? __('Edit branch') : __('Add branch')" :back="route('app.branches.index')" />
    <form method="POST" action="{{ $editing ? route('app.branches.update', $branch) : route('app.branches.store') }}" class="grid max-w-3xl gap-4">
        @csrf @if ($editing) @method('PUT') @endif

        <div class="card grid gap-4">
            <div class="grid gap-3 sm:grid-cols-2">
                <x-field name="name" :label="__('Branch name')" :value="$branch->name" required id="b_name" />
                <x-field name="name_bn" :label="__('Branch name (Bangla)')" :value="$branch->name_bn" id="b_name_bn" />
                <x-field name="code" :label="__('Branch code')" :value="$branch->code" required id="b_code" :hint="__('Short code, e.g. DHK or CTG.')" />
                <x-field name="phone" :label="__('Phone')" :value="$branch->phone" id="b_phone" />
                <x-field name="email" type="email" :label="__('Email')" :value="$branch->email" id="b_email" />
                <x-field name="address" :label="__('Address')" :value="$branch->address" id="b_address" />
            </div>
            <label class="flex items-center gap-2 text-sm font-bold">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $branch->is_active))> {{ __('Active') }}
            </label>
        </div>

        @unless ($editing)
            <div class="card grid gap-4">
                <div>
                    <h2 class="font-black">👤 {{ __('Branch manager (optional)') }}</h2>
                    <p class="text-xs text-slate-400">{{ __('Creates a login for the person who will run this branch. You can add more managers later.') }}</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-field name="manager_name" :label="__('Name')" id="m_name" />
                    <x-field name="manager_email" type="email" :label="__('Email')" id="m_email" />
                    <x-field name="manager_phone" :label="__('Phone')" id="m_phone" />
                    <x-field name="manager_password" type="password" :label="__('Password')" id="m_password" />
                </div>
            </div>
        @endunless

        <div class="flex gap-2"><button class="btn-primary">💾 {{ __('Save') }}</button><a href="{{ route('app.branches.index') }}" class="btn-ghost">{{ __('Cancel') }}</a></div>
    </form>
@endsection
