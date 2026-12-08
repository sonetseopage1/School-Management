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
        <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 p-3">
            @csrf
            <button class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold text-red-500 hover:bg-red-50">
                <span class="flex w-6 justify-center text-lg"><x-icon name="🚪" /></span> {{ __('Logout') }}
            </button>
        </form>
    </aside>

    <div class="lg:pl-64">
        {{-- Top app bar --}}
        <header class="no-print sticky top-0 z-30 border-b border-slate-100 bg-white/95 backdrop-blur-xl">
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
                @include('partials.lang-switch')
                <a href="{{ route('app.messages') }}" class="relative flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-lg" aria-label="{{ __('Messages') }}">
                    <x-icon name="🔔" />
                    @if ($unread)<span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-coral px-1 text-[10px] font-black text-white">{{ n($unread) }}</span>@endif
                </a>
                <a href="{{ route('app.profile') }}" class="shrink-0"><img src="{{ $me->avatarUrl() }}" class="h-10 w-10 rounded-xl object-cover" alt=""></a>
            </div>
        </header>

        @if (session('ok'))
            <div data-flash class="no-print fixed left-1/2 top-20 z-[60] w-[calc(100%-2rem)] max-w-md -translate-x-1/2 rounded-2xl bg-green-600 px-5 py-3 text-sm font-bold text-white shadow-xl transition duration-500">✅ {{ session('ok') }}</div>
        @endif
        @if ($errors->any())
            <div class="no-print mx-auto mt-4 max-w-6xl px-4 lg:px-8">
                <div class="rounded-2xl border border-red-100 bg-red-50 p-4 text-sm font-semibold text-red-600">
                    @foreach ($errors->all() as $e)<div>⚠️ {{ $e }}</div>@endforeach
                </div>
            </div>
        @endif

        <main class="mx-auto max-w-6xl px-4 pb-28 pt-5 lg:px-8 lg:pb-12">
            @yield('content')
        </main>
    </div>

    {{-- Mobile bottom navigation (app-like) --}}
    <nav class="no-print safe-bottom fixed inset-x-0 bottom-0 z-40 border-t border-slate-100 bg-white/95 backdrop-blur-xl lg:hidden">
        <div class="mx-auto grid max-w-lg grid-cols-5">
            @foreach ($nav['main'] as $item)
                <a href="{{ route($item['route']) }}" class="relative flex flex-col items-center gap-0.5 py-2 text-[11px] font-extrabold {{ $isActive($item) ? 'text-brand' : 'text-slate-400' }}">
                    <span class="flex h-8 w-12 items-center justify-center rounded-full text-xl transition {{ $isActive($item) ? 'bg-blue-50' : '' }}"><x-icon :name="$item['icon']" /></span>
                    <span class="max-w-full truncate px-1">{{ $item['label'] }}</span>
                    @if ($item['route'] === 'app.messages' && $unread)<span class="absolute right-4 top-1 h-2.5 w-2.5 rounded-full bg-coral"></span>@endif
                </a>
            @endforeach
            <button type="button" data-toggle="#moreSheet" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-extrabold {{ $moreActive ? 'text-brand' : 'text-slate-400' }}">
                <span class="flex h-8 w-12 items-center justify-center rounded-full text-xl {{ $moreActive ? 'bg-blue-50' : '' }}"><x-icon name="☰" /></span>
                <span>{{ __('More') }}</span>
            </button>
        </div>
    </nav>

    {{-- "More" bottom sheet --}}
    <div id="moreSheet" class="no-print fixed inset-0 z-50 hidden lg:hidden">
        <div class="absolute inset-0 bg-ink/50" data-close="#moreSheet"></div>
        <div class="safe-bottom absolute inset-x-0 bottom-0 max-h-[80vh] overflow-y-auto rounded-t-[2rem] bg-white p-5 shadow-2xl">
            <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-slate-200"></div>
            <div class="mb-4 flex items-center gap-3">
                <img src="{{ $me->avatarUrl() }}" class="h-12 w-12 rounded-2xl object-cover" alt="">
                <div class="min-w-0">
                    <div class="truncate font-black">{{ $me->displayName() }}</div>
                    <div class="text-xs font-bold text-slate-400">{{ $me->roleLabel() }}</div>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-4">
                @foreach ($nav['more'] as $item)
                    <a href="{{ route($item['route']) }}" class="flex flex-col items-center gap-1.5 rounded-2xl p-3 text-center text-xs font-extrabold {{ $isActive($item) ? 'bg-blue-50 text-brand' : 'bg-slate-50 text-slate-600' }}">
                        <span class="text-2xl"><x-icon :name="$item['icon']" /></span>
                        <span class="leading-tight">{{ $item['label'] }}</span>
                    </a>
                @endforeach
                <a href="{{ route('home') }}" class="flex flex-col items-center gap-1.5 rounded-2xl bg-slate-50 p-3 text-center text-xs font-extrabold text-slate-600"><span class="text-2xl"><x-icon name="🌐" /></span><span>{{ __('Website') }}</span></a>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <button class="btn-danger w-full">🚪 {{ __('Logout') }}</button>
            </form>
        </div>
    </div>
</body>
</html>
