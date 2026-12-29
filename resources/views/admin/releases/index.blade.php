@extends('layouts.app')
@section('title', __('App updates'))
@section('content')
    <x-head :title="__('App updates')" :sub="__('Publish a new Android build. Phones with an older mandatory version are blocked until they update.')" />

    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        <div class="card !p-4"><div class="text-xs font-bold text-slate-500">{{ __('Latest version') }}</div><div class="mt-1 text-xl font-black">{{ $releases->first()?->version_name ?? '—' }} @if ($releases->first())<span class="text-sm font-bold text-slate-400">({{ n($releases->first()->version_code) }})</span>@endif</div></div>
        <div class="card !p-4"><div class="text-xs font-bold text-slate-500">{{ __('Oldest version allowed') }}</div><div class="mt-1 text-xl font-black">{{ $minimumCode ? n($minimumCode) : __('Any') }}</div></div>
        <div class="card !p-4"><div class="text-xs font-bold text-slate-500">{{ __('Phones registered for push') }}</div><div class="mt-1 text-xl font-black">{{ n($devices) }} <span class="badge {{ $pushReady ? 'bg-green-50 text-green-600' : 'bg-amber-50 text-amber-600' }}">{{ $pushReady ? __('Push ready') : __('Push not set up') }}</span></div></div>
    </div>

    <div class="grid gap-4 lg:grid-cols-[1fr_1.2fr]">
        <form method="POST" action="{{ route('app.releases.store') }}" enctype="multipart/form-data" class="card space-y-3 self-start">
            @csrf
            <h2 class="font-black"><x-icon name="📱" /> {{ __('Publish a release') }}</h2>
            <div class="grid gap-3 sm:grid-cols-2">
                <x-field name="version_name" :label="__('Version name')" placeholder="1.0.1" required />
                <x-field name="version_code" type="number" min="1" :label="__('Version code')" :value="($releases->first()?->version_code ?? 0) + 1" :hint="__('Must match VERSION_CODE in mobile/app.version')" required />
            </div>
            <x-field name="apk" type="file" :label="__('APK file')" accept=".apk" />
            <x-field name="apk_url" type="url" :label="__('…or a link to the APK')" placeholder="https://" />
            <x-field name="notes" type="textarea" rows="2" :label="__('What is new')" />
            <x-field name="notes_bn" type="textarea" rows="2" :label="__('What is new (Bangla)')" />
            <label class="flex items-start gap-2 rounded-2xl bg-red-50 p-3 text-sm font-bold text-red-700">
                <input type="checkbox" name="is_mandatory" value="1" class="mt-0.5 h-5 w-5 rounded" @checked(old('is_mandatory'))>
                <span>{{ __('Force everyone to update') }}<span class="block text-xs font-semibold">{{ __('Older apps cannot be used until the new version is installed.') }}</span></span>
            </label>
            <button class="btn-primary">🚀 {{ __('Publish') }}</button>
        </form>

        <div class="card">
            <h2 class="font-black">{{ __('Releases') }}</h2>
            <ul class="mt-3 grid gap-2">
                @forelse ($releases as $r)
                    <li class="rounded-2xl bg-slate-50 p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-black">v{{ $r->version_name }}</span>
                                <span class="badge bg-slate-100 text-slate-500">{{ n($r->version_code) }}</span>
                                @if ($r->is_mandatory)<span class="badge bg-red-50 text-red-600">{{ __('Mandatory') }}</span>@endif
                                @if ($loop->first)<span class="badge bg-green-50 text-green-600">{{ __('Latest') }}</span>@endif
                            </div>
                            <div class="flex gap-1">
                                <a href="{{ $r->downloadUrl() }}" class="btn-soft btn-sm">⬇️</a>
                                <form method="POST" action="{{ route('app.releases.destroy', $r) }}" data-confirm="{{ __('Delete this release?') }}" class="flex">@csrf @method('DELETE')<button class="btn-danger btn-sm">🗑️</button></form>
                            </div>
                        </div>
                        <div class="mt-1 text-xs text-slate-500">{{ $r->created_at->format('d M Y, H:i') }}@if ($r->author) · {{ $r->author->displayName() }}@endif</div>
                        @if ($r->notes)<p class="mt-2 text-sm text-slate-600">{{ $r->notes }}</p>@endif
                    </li>
                @empty
                    <li class="text-sm text-slate-400">{{ __('No release published yet.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
