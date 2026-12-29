<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head', ['title' => trim($__env->yieldContent('title', __('Dashboard'))).' · '.config('school.name')])
</head>
@php
    $me = auth()->user();
    $nav = \App\Support\Nav::for($me);
    $unread = $me->unreadMessages();
    $isActive = fn ($item) => request()->routeIs($item['match']);
    $moreActive = collect($nav['more'])->contains($isActive);
@endphp
<body class="bg-cream text-ink antialiased">

    {{-- Desktop sidebar --}}
    <aside class="no-print fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-slate-100 bg-white lg:flex">
        <a href="{{ route('home') }}" class="flex items-center gap-3 px-5 py-5">
            <x-school-logo class="h-11 w-11"><span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-brand text-sunshine text-2xl shadow-lg"><x-icon name="🎓" /></span></x-school-logo>
            <span>
                <span class="block font-display text-xl font-bold leading-tight">{{ config('school.short_name') }}<span class="text-brand">.</span></span>
                <span class="block text-[10px] font-extrabold uppercase tracking-[.2em] text-slate-400">{{ $me->roleLabel() }}</span>
            </span>
        </a>
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-4">
            @foreach (array_merge($nav['main'], $nav['more']) as $item)
                <a href="{{ route($item['route']) }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold transition {{ $isActive($item) ? 'bg-brand text-white shadow-md' : 'text-slate-600 hover:bg-slate-50' }}">
                    <span class="flex w-6 justify-center text-lg"><x-icon :name="$item['icon']" /></span>
                    <span>{{ $item['label'] }}</span>
                    @if ($item['route'] === 'app.messages' && $unread)
                        <span class="ml-auto rounded-full bg-coral px-2 py-0.5 text-[10px] font-black text-white">{{ n($unread) }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        <form method="POST" action="{{ route('logout') }}" data-confirm="{{ __('Do you want to log out?') }}" data-confirm-icon="question" data-confirm-yes="{{ __('Logout') }}" class="border-t border-slate-100 p-3">
            @csrf
            <button class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold text-red-500 hover:bg-red-50">
                <span class="flex w-6 justify-center text-lg"><x-icon name="🚪" /></span> {{ __('Logout') }}
            </button>
        </form>
    </aside>

    <div class="lg:pl-64">
        {{-- Top app bar --}}
        @hasSection('hero')
            {{-- phones: a navy top bar that stays put while the page scrolls (the hero below continues it) --}}
            <div class="no-print sticky top-0 z-30 flex items-center justify-end gap-2 bg-[#0a2a5e] px-4 py-2.5 text-white lg:hidden">
                <div class="on-navy min-w-0 flex-1">@include('partials.branch-switch', ['onNavy' => true])</div>
                @include('partials.lang-switch')
                <a href="{{ route('app.messages') }}" class="relative flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-lg" aria-label="{{ __('Messages') }}">
                    <x-icon name="🔔" />
                    @if ($unread)<span class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-black text-white">{{ n($unread) }}</span>@endif
                </a>
                <a href="{{ route('app.profile') }}" class="shrink-0"><img src="{{ $me->avatarUrl() }}" class="h-10 w-10 rounded-full border-2 border-white/60 object-cover" alt=""></a>
            </div>
        @endif
        <header class="no-print sticky top-0 z-30 @hasSection('hero') max-lg:hidden @endif border-b border-slate-100 bg-white/95 backdrop-blur-xl">
            <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-3 lg:px-8">
                <a href="{{ route('app.dashboard') }}" class="shrink-0 lg:hidden">
                    <x-school-logo class="h-10 w-10"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand text-sunshine text-xl shadow-md"><x-icon name="🎓" /></span></x-school-logo>
                </a>
                <div class="min-w-0 flex-1">
                    <div class="truncate text-lg font-black leading-tight">@yield('title', __('Dashboard'))</div>
                    @hasSection('subtitle')
                        <div class="truncate text-xs text-slate-500">@yield('subtitle')</div>
                    @endif
                </div>
                @include('partials.branch-switch')
                @include('partials.lang-switch')
                <a href="{{ route('app.messages') }}" class="relative flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-lg" aria-label="{{ __('Messages') }}">
                    <x-icon name="🔔" />
                    @if ($unread)<span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-coral px-1 text-[10px] font-black text-white">{{ n($unread) }}</span>@endif
                </a>
                <a href="{{ route('app.profile') }}" class="shrink-0"><img src="{{ $me->avatarUrl() }}" class="h-10 w-10 rounded-xl object-cover" alt=""></a>
            </div>
        </header>

        <x-toasts />

        <main class="mx-auto max-w-6xl px-4 pb-28 pt-5 lg:px-8 lg:pb-12">
            @yield('content')
        </main>
    </div>

    {{-- Mobile bottom navigation (app-like) --}}
    <nav class="app-bottom-nav no-print safe-bottom fixed inset-x-0 bottom-0 z-40 border-t-2 border-sunshine bg-brand text-white shadow-[0_-10px_30px_-12px_rgba(15,23,42,0.45)] lg:hidden">
        <div class="mx-auto grid max-w-lg" style="grid-template-columns: repeat({{ count($nav['main']) + 1 }}, minmax(0, 1fr))">
            @foreach ($nav['main'] as $item)
                <a href="{{ route($item['route']) }}" class="relative flex flex-col items-center gap-0.5 py-2 text-[11px] font-extrabold {{ $isActive($item) ? 'text-sunshine' : 'text-white/60' }}">
                    <span class="flex h-8 w-12 items-center justify-center rounded-full text-xl transition {{ $isActive($item) ? 'bg-white/15' : '' }}"><x-icon :name="$item['icon']" /></span>
                    <span class="max-w-full truncate px-1">{{ $item['label'] }}</span>
                    @if ($item['route'] === 'app.messages' && $unread)<span class="absolute right-4 top-1 h-2.5 w-2.5 rounded-full bg-coral"></span>@endif
                </a>
            @endforeach
            <button type="button" data-toggle="#moreSheet" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-extrabold {{ $moreActive ? 'text-sunshine' : 'text-white/60' }}">
                <span class="flex h-8 w-12 items-center justify-center rounded-full text-xl {{ $moreActive ? 'bg-white/15' : '' }}"><x-icon name="☰" /></span>
                <span>{{ __('More') }}</span>
            </button>
        </div>
    </nav>

    {{-- "More" bottom sheet --}}
    @php $chipTones = ['bg-sky-100 text-sky-600', 'bg-violet-100 text-violet-600', 'bg-emerald-100 text-emerald-600', 'bg-amber-100 text-amber-600', 'bg-rose-100 text-rose-500', 'bg-orange-100 text-orange-500']; @endphp
    <div id="moreSheet" class="no-print fixed inset-0 z-50 hidden lg:hidden">
        <div class="absolute inset-0 bg-ink/50 backdrop-blur-[2px]" data-close="#moreSheet"></div>
        <div class="absolute inset-x-0 bottom-0 flex max-h-[85vh] flex-col rounded-t-[2rem] bg-cream shadow-[0_-20px_50px_-20px_rgba(10,42,94,.6)]">
            <div class="shrink-0 px-5 pt-3">
                <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-slate-300"></div>
                <div class="flex items-center gap-3 rounded-3xl bg-brand p-3 text-white">
                    <img src="{{ $me->avatarUrl() }}" class="h-12 w-12 rounded-full border-2 border-white/60 object-cover" alt="">
                    <div class="min-w-0 flex-1">
                        <div class="truncate font-black">{{ $me->displayName() }}</div>
                        <div class="text-xs font-bold text-blue-100">{{ $me->roleLabel() }}</div>
                    </div>
                    <a href="{{ route('app.profile') }}" class="rounded-full bg-white/15 px-3 py-1.5 text-xs font-extrabold">{{ __('Profile') }}</a>
                </div>
            </div>
            <div class="flex-1 overflow-y-auto px-5 pb-2 pt-4">
                <div class="grid grid-cols-3 gap-2.5 sm:grid-cols-4">
                    @foreach ($nav['more'] as $item)
                        <a href="{{ route($item['route']) }}" class="flex flex-col items-center gap-2 rounded-2xl border p-3 text-center text-[11px] font-extrabold shadow-sm transition active:scale-95 {{ $isActive($item) ? 'border-brand bg-blue-50 text-brand' : 'border-slate-100 bg-white text-slate-600' }}">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl text-xl {{ $chipTones[$loop->index % count($chipTones)] }}"><x-icon :name="$item['icon']" /></span>
                            <span class="leading-tight">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                    <a href="{{ route('home') }}" class="flex flex-col items-center gap-2 rounded-2xl border border-slate-100 bg-white p-3 text-center text-[11px] font-extrabold text-slate-600 shadow-sm transition active:scale-95">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-xl text-slate-500"><x-icon name="🌐" /></span><span>{{ __('Website') }}</span>
                    </a>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" data-confirm="{{ __('Do you want to log out?') }}" data-confirm-icon="question" data-confirm-yes="{{ __('Logout') }}" class="shrink-0 px-5 pt-3" style="padding-bottom: calc(1.25rem + env(safe-area-inset-bottom))">
                @csrf
                <button class="flex w-full items-center gap-3 rounded-2xl border border-red-100 bg-white p-2.5 text-left shadow-sm transition active:scale-[.98]"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-xl text-red-500"><x-icon name="🚪" /></span><span class="flex-1 text-sm font-black text-red-600">{{ __('Logout') }}</span><span class="pr-2 text-lg font-black text-red-300">›</span></button>
            </form>
        </div>
    </div>
</body>
</html>
