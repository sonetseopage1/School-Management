@extends('layouts.app')
@section('title', __('Resource categories'))
@section('content')
    <x-head :title="__('Resource categories')" :back="route('app.resources.manage')" />

    <form method="POST" action="{{ route('app.resources.categories.store') }}" class="card mb-4 grid gap-3 sm:grid-cols-[1fr_1fr_8rem_auto] sm:items-end">
        @csrf
        <x-field name="name" :label="__('Name')" required id="cat_name" />
        <x-field name="name_bn" :label="__('Name (Bangla)')" id="cat_name_bn" />
        <x-field name="sort_order" type="number" :label="__('Order')" id="cat_sort" min="0" />
        <input type="hidden" name="is_active" value="1">
        <button class="btn-primary">➕ {{ __('Add') }}</button>
    </form>

    <div class="grid gap-3">
        @forelse ($categories as $c)
            @if (! $c->isEditableBy(auth()->user()))
                <div class="card !p-4 flex items-center justify-between gap-3">
                    <span class="font-black">{{ $c->t('name') }}</span>
                    <span class="badge bg-slate-100 text-slate-500"><x-icon name="🏢" /> {{ __('Head office') }} · {{ n($c->resources_count) }} {{ __('resources') }}</span>
                </div>
                @continue
            @endif
            <div class="card !p-4">
                <form method="POST" action="{{ route('app.resources.categories.update', $c) }}" class="grid gap-3 sm:grid-cols-[1fr_1fr_8rem_auto_auto] sm:items-end">
                    @csrf @method('PUT')
                    <div><label class="label" for="n{{ $c->id }}">{{ __('Name') }}<span class="text-red-400"> *</span></label><input id="n{{ $c->id }}" name="name" value="{{ $c->name }}" class="input" required></div>
                    <div><label class="label" for="b{{ $c->id }}">{{ __('Name (Bangla)') }}</label><input id="b{{ $c->id }}" name="name_bn" value="{{ $c->name_bn }}" class="input"></div>
                    <div><label class="label" for="s{{ $c->id }}">{{ __('Order') }}</label><input id="s{{ $c->id }}" type="number" min="0" name="sort_order" value="{{ $c->sort_order }}" class="input"></div>
                    <label class="flex items-center gap-2 pb-2.5 text-sm font-bold">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked($c->is_active)> {{ __('Active') }}
                    </label>
                    <div class="flex items-center gap-2 pb-0.5">
                        <button class="btn-soft btn-sm">💾 {{ __('Save') }}</button>
                        <span class="text-xs text-slate-400">{{ n($c->resources_count) }} {{ __('resources') }}</span>
                    </div>
                </form>
                <form method="POST" action="{{ route('app.resources.categories.destroy', $c) }}" data-confirm="{{ __('Delete this category?') }}" class="mt-2 text-right">@csrf @method('DELETE')<button class="btn-danger btn-sm">🗑️ {{ __('Delete') }}</button></form>
            </div>
        @empty
            <x-empty icon="🗂️" :text="__('No categories yet.')" />
        @endforelse
    </div>
@endsection
