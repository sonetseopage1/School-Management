<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head', ['title' => trim($__env->yieldContent('title')) ? trim($__env->yieldContent('title')).' | '.config('school.name') : config('school.name').' | '.__('School Management Portal')])
</head>
@php
    $bn = app()->getLocale() === 'bn';
    $schoolName = $bn ? config('school.name_bn') : config('school.name');
    $isHome = request()->routeIs('home');
    $portal = auth()->check() ? route('app.dashboard') : route('login');
    $results = auth()->check() ? route('app.dashboard') : route('login', ['role' => 'student']);

    // label, url, active route pattern, dropdown items
    $menu = [
        ['Home', route('home'), 'home', []],
        ['About', route('home').'#why', null, []],
        ['Academics', route('home').'#programs', 'teachers', [['Programs', route('home').'#programs'], ['Teachers', route('teachers')], ['Admission', route('admission')]]],
        ['Campus Life', route('home').'#campus', 'gallery', [['Facilities', route('home').'#campus'], ['Gallery', route('gallery')], ['FAQ', route('faq')]]],
        ['Results', $results, null, []],
        ['Notice', route('public.notices'), 'public.notice*', []],
        ['Contact', route('contact'), 'contact', []],
    ];
    $mobile = [
        ['home', 'Home', 'home', '🏠'],
        ['teachers', 'Teachers', 'teachers', '👩‍🏫'],
        ['public.notices', 'Notices', 'public.notice*', '📢'],
        ['contact', 'Contact', 'contact', '✉️'],
    ];
    $active = fn ($p) => $p && request()->routeIs($p);
@endphp
<body class="landing bg-white pb-20 text-ink antialiased lg:pb-0">

    <header class="{{ $isHome ? 'absolute inset-x-0 top-0' : 'sticky top-0 bg-brand' }} z-50 text-white">
        <nav class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-2.5 lg:px-8">
            <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2.5">
                <x-school-logo class="h-11 w-11 rounded-full bg-white p-1 sm:h-12 sm:w-12 xl:h-14 xl:w-14"><x-crest class="h-11 w-11 sm:h-12 sm:w-12 xl:h-14 xl:w-14" /></x-school-logo>
                <span class="min-w-0">
                    <span class="block max-w-56 text-sm font-bold leading-tight lg:max-w-40 xl:max-w-56 xl:text-base">{{ $schoolName }}</span>
                    <span class="block text-[10px] text-blue-100">{{ config('school.motto') }}</span>
                </span>
            </a>

            <div class="hidden items-center gap-3 lg:flex 2xl:gap-6">
                @foreach ($menu as [$label, $url, $pattern, $items])
                    <div class="group relative">
                        <a href="{{ $url }}" class="flex items-center gap-1 whitespace-nowrap border-b-2 py-2 text-[13px] font-semibold xl:text-sm transition hover:text-sunshine {{ $active($pattern) ? 'border-sunshine text-sunshine' : 'border-transparent' }}">
                            {{ __($label) }}@if ($items)<span class="text-[10px]">▾</span>@endif
                        </a>
                        @if ($items)
                            <div class="invisible absolute left-0 top-full w-44 rounded-xl bg-white py-2 text-ink opacity-0 shadow-xl transition group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
                                @foreach ($items as [$text, $href])
                                    <a href="{{ $href }}" class="block px-4 py-2 text-sm font-semibold hover:bg-blue-50">{{ __($text) }}</a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="flex shrink-0 items-center gap-2">
                @include('partials.lang-switch')
                <a href="{{ $portal }}" class="hidden whitespace-nowrap rounded-full border border-white/40 px-4 py-2 text-xs font-bold transition hover:bg-white/10 sm:inline-flex lg:px-3 xl:px-4">{{ auth()->check() ? __('My Portal') : __('Login') }}</a>
                <a href="{{ route('admission') }}" class="hidden whitespace-nowrap rounded-full bg-sunshine px-5 py-2.5 text-xs font-bold text-brand transition hover:brightness-105 md:inline-flex lg:hidden xl:inline-flex">{{ __('Apply for Admission') }}&nbsp;→</a>
                <details class="lg:hidden">
                    <summary class="flex h-9 w-9 cursor-pointer list-none items-center justify-center rounded-full border border-white/40 text-xl" aria-label="{{ __('Menu') }}"><x-icon name="☰" /></summary>
                    <div class="absolute inset-x-0 top-full max-h-[70vh] overflow-y-auto bg-white px-5 py-3 text-ink shadow-xl">
                        @foreach ($menu as [$label, $url, $pattern, $items])
                            <a href="{{ $url }}" onclick="this.closest('details').open = false" class="block border-b border-slate-100 py-2.5 text-sm font-bold">{{ __($label) }}</a>
                            @foreach ($items as [$text, $href])
                                <a href="{{ $href }}" onclick="this.closest('details').open = false" class="block py-2 pl-4 text-sm text-slate-600">{{ __($text) }}</a>
                            @endforeach
                        @endforeach
                    </div>
                </details>
            </div>
        </nav>
    </header>

    @if (session('ok'))
        <div data-flash class="fixed left-1/2 top-24 z-[60] w-[calc(100%-2rem)] max-w-md -translate-x-1/2 rounded-2xl bg-green-600 px-5 py-3 text-sm font-bold text-white shadow-xl transition duration-500">✅ {{ session('ok') }}</div>
    @endif

    <main>@yield('content')</main>

    <footer class="bg-brand text-white">
        <div class="mx-auto max-w-7xl px-5 lg:px-8">
            <div class="flex flex-col items-center justify-between gap-6 py-6 lg:flex-row">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <x-school-logo class="h-14 w-14 rounded-full bg-white p-1"><x-crest class="h-14 w-14" /></x-school-logo>
                    <span>
                        <span class="block max-w-56 font-bold leading-tight">{{ $schoolName }}</span>
                        <span class="block text-[11px] text-blue-100">{{ config('school.motto') }}</span>
                    </span>
                </a>
                <div class="flex flex-wrap items-center justify-center gap-y-2 divide-x divide-white/20 text-sm">
                    @foreach ($menu as [$label, $url])
                        <a href="{{ $url }}" class="px-3 hover:text-sunshine">{{ __($label) }}</a>
                    @endforeach
                </div>
                <div class="flex gap-3">
                    @foreach ([
                        'facebook' => 'M14 8.500V7c0-.8.5-1 1-1h2V3h-3c-2.800 0-4 1.800-4 4v1.500H8V12h2v9h4v-9h2.700l.5-3.500z',
                        'youtube' => 'M21.600 7.200a2.700 2.700 0 0 0-1.900-1.900C18 4.800 12 4.800 12 4.800s-6 0-7.700.5a2.700 2.700 0 0 0-1.900 1.900C2 8.900 2 12 2 12s0 3.100.4 4.800a2.700 2.700 0 0 0 1.900 1.9c1.700.5 7.700.5 7.700.5s6 0 7.700-.5a2.700 2.700 0 0 0 1.9-1.9c.4-1.700.4-4.8.4-4.8s0-3.100-.4-4.8zM10 15V9l5.200 3z',
                        'linkedin' => 'M4 9h3.5v11H4zM5.800 3.8a2 2 0 1 1 0 4 2 2 0 0 1 0-4zM10 9h3.3v1.5c.5-.9 1.7-1.8 3.4-1.8 3.5 0 4.1 2.3 4.1 5.2V20h-3.5v-5.4c0-1.3 0-2.9-1.8-2.9s-2 1.4-2 2.8V20H10z',
                    ] as $network => $path)
                        <a href="{{ config('school.social.'.$network) }}" aria-label="{{ ucfirst($network) }}" class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-brand transition hover:bg-sunshine">
                            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="currentColor" aria-hidden="true"><path d="{{ $path }}"/></svg>
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="flex flex-col items-center justify-between gap-3 border-t border-white/10 py-4 text-center text-xs text-blue-100 lg:flex-row">
                <p>© {{ n(date('Y')) }} {{ $schoolName }}. {{ __('All rights reserved.') }}</p>
                <p class="flex flex-wrap justify-center gap-4">
                    <a href="{{ $portal }}" class="hover:text-white">{{ __('Portal Login') }}</a>
                    <a href="{{ route('page', 'privacy') }}" class="hover:text-white">{{ __('Privacy Policy') }}</a>
                    <a href="{{ route('page', 'terms') }}" class="hover:text-white">{{ __('Terms & Conditions') }}</a>
                </p>
                <p class="italic">{{ __('Education Today.') }} <span class="text-sunshine">{{ __('A Better Tomorrow.') }}</span></p>
            </div>
        </div>
    </footer>

    {{-- Mobile bottom navigation --}}
    <nav class="safe-bottom fixed inset-x-0 bottom-0 z-40 border-t border-slate-100 bg-white/95 backdrop-blur-xl lg:hidden">
        <div class="mx-auto grid max-w-lg grid-cols-5">
            @foreach ($mobile as [$route, $label, $pattern, $icon])
                <a href="{{ route($route) }}" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-extrabold {{ $active($pattern) ? 'text-brand' : 'text-slate-400' }}">
                    <span class="flex h-8 w-12 items-center justify-center rounded-full text-xl {{ $active($pattern) ? 'bg-blue-50' : '' }}"><x-icon :name="$icon" /></span>{{ __($label) }}
                </a>
            @endforeach
            <a href="{{ $portal }}" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-extrabold {{ $active('login') ? 'text-brand' : 'text-slate-400' }}">
                <span class="flex h-8 w-12 items-center justify-center rounded-full text-xl {{ $active('login') ? 'bg-blue-50' : '' }}"><x-icon name="🔐" /></span>{{ auth()->check() ? __('Portal') : __('Login') }}
            </a>
        </div>
    </nav>
</body>
</html>
