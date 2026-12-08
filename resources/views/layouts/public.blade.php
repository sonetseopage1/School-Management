<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head', ['title' => trim($__env->yieldContent('title')) ? trim($__env->yieldContent('title')).' | '.config('school.name') : config('school.name').' | '.__('School Management Portal')])
</head>
@php
    $bn = app()->getLocale() === 'bn';
    $links = [
        ['home', 'Home', 'home', '🏠'],
        ['teachers', 'Teachers', 'teachers', '👩‍🏫'],
        ['public.notices', 'Notices', 'public.notice*', '📢'],
        ['gallery', 'Gallery', 'gallery', '🖼️'],
    ];
    $active = fn ($p) => request()->routeIs($p);
@endphp
<body class="bg-white pb-20 text-ink antialiased lg:pb-0">

    <div class="flex items-center justify-center gap-1.5 whitespace-nowrap bg-brand px-2 py-1.5 text-[11px] text-white min-[360px]:text-xs sm:gap-3 sm:px-4 sm:text-sm">
        <span>{{ __('Admission Open for :year Session!', ['year' => n((int) config('school.academic_year') + 1)]) }}</span>
        <a href="{{ route('admission') }}" class="font-extrabold text-sunshine underline underline-offset-4">{{ __('Apply Now →') }}</a>
    </div>

    <header class="sticky top-0 z-50 border-b-2 border-sunshine bg-white/95 backdrop-blur-xl">
        <nav class="mx-auto flex max-w-7xl items-center justify-between gap-2 px-3 py-2 sm:gap-4 sm:px-5 lg:px-8">
            <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2 sm:gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-2xl bg-brand text-sunshine text-xl shadow-lg sm:h-10 sm:w-10 sm:text-2xl"><x-icon name="🎓" /></div>
                <div class="min-w-0">
                    <div class="truncate font-display text-lg font-bold text-ink sm:text-2xl">{{ config('school.short_name') }}<span class="text-brand">.</span></div>
                    <div class="truncate text-[8px] font-extrabold uppercase tracking-wide text-slate-400 sm:text-[10px] sm:tracking-[.2em]">{{ config('school.tagline') }}</div>
                </div>
            </a>

            <div class="hidden items-center gap-7 lg:flex">
                <a href="{{ route('home') }}" class="text-sm font-bold hover:text-brand">{{ __('Home') }}</a>
                <a href="{{ route('home') }}#about" class="text-sm font-bold hover:text-brand">{{ __('About Us') }}</a>
                <a href="{{ route('teachers') }}" class="text-sm font-bold hover:text-brand">{{ __('Teachers') }}</a>
                <a href="{{ route('public.notices') }}" class="text-sm font-bold hover:text-brand">{{ __('Notices') }}</a>
                <a href="{{ route('gallery') }}" class="text-sm font-bold hover:text-brand">{{ __('Gallery') }}</a>
                <a href="{{ route('faq') }}" class="text-sm font-bold hover:text-brand">{{ __('FAQ') }}</a>
                <a href="{{ route('home') }}#contact" class="text-sm font-bold hover:text-brand">{{ __('Contact') }}</a>
            </div>

            <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                @include('partials.lang-switch')
                @auth
                    <a href="{{ route('app.dashboard') }}" class="inline-flex whitespace-nowrap rounded-xl bg-brand px-3 py-2 text-xs font-extrabold text-white shadow-lg transition hover:bg-blue-700 sm:px-4 sm:text-sm">{{ __('My Portal') }} ↗</a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex whitespace-nowrap rounded-xl bg-brand px-3 py-2 text-xs font-extrabold text-white shadow-lg transition hover:bg-blue-700 sm:px-4 sm:text-sm"><span class="min-[360px]:hidden">{{ __('Login') }}</span><span class="hidden min-[360px]:inline">{{ __('Portal Login') }}</span>&nbsp;↗</a>
                @endauth
            </div>
        </nav>
    </header>

    @if (session('ok'))
        <div data-flash class="fixed left-1/2 top-24 z-[60] w-[calc(100%-2rem)] max-w-md -translate-x-1/2 rounded-2xl bg-green-600 px-5 py-3 text-sm font-bold text-white shadow-xl transition duration-500">✅ {{ session('ok') }}</div>
    @endif

    <main>@yield('content')</main>

    <footer class="border-t-4 border-sunshine bg-brand text-white">
        <div class="mx-auto grid max-w-7xl gap-10 px-5 py-14 sm:grid-cols-2 lg:grid-cols-4 lg:px-8">
            <div class="sm:col-span-2 lg:col-span-1">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand text-sunshine text-3xl"><x-icon name="🎓" /></div>
                    <div><div class="text-xl font-black">{{ config('school.short_name') }}.</div><div class="text-[10px] font-bold uppercase tracking-[.2em] text-slate-400">{{ config('school.tagline') }}</div></div>
                </a>
                <p class="mt-5 max-w-xs text-sm leading-7 text-slate-300">{{ __('Building knowledge, discipline and character — from Class Six to HSC and beyond.') }}</p>
            </div>
            <div>
                <h3 class="font-black">{{ __('Quick Links') }}</h3>
                <div class="mt-5 space-y-3 text-sm text-slate-300">
                    <a class="block hover:text-sunshine" href="{{ route('home') }}#about">{{ __('About Our School') }}</a>
                    <a class="block hover:text-sunshine" href="{{ route('teachers') }}">{{ __('Our Teachers') }}</a>
                    <a class="block hover:text-sunshine" href="{{ route('gallery') }}">{{ __('Photo Gallery') }}</a>
                    <a class="block hover:text-sunshine" href="{{ route('faq') }}">{{ __('FAQs') }}</a>
                    <a class="block hover:text-sunshine" href="{{ route('admission') }}">{{ __('Admission') }}</a>
                </div>
            </div>
            <div>
                <h3 class="font-black">{{ __('School Portal') }}</h3>
                <div class="mt-5 space-y-3 text-sm text-slate-300">
                    <a class="block hover:text-sunshine" href="{{ route('login', ['role' => 'student']) }}">{{ __('Student Login') }}</a>
                    <a class="block hover:text-sunshine" href="{{ route('login', ['role' => 'guardian']) }}">{{ __('Guardian Login') }}</a>
                    <a class="block hover:text-sunshine" href="{{ route('login', ['role' => 'teacher']) }}">{{ __('Teacher Login') }}</a>
                    <a class="block hover:text-sunshine" href="{{ route('login', ['role' => 'admin']) }}">{{ __('Admin Login') }}</a>
                </div>
            </div>
            <div>
                <h3 class="font-black">{{ __('Get in Touch') }}</h3>
                <div class="mt-5 space-y-4 text-sm text-slate-300">
                    <p><x-icon name="📍" class="mr-1 text-sunshine" /> {{ $bn ? config('school.address_bn') : config('school.address') }}</p>
                    <p><x-icon name="📞" class="mr-1 text-sunshine" /> {{ config('school.phone') }}</p>
                    <p><x-icon name="✉️" class="mr-1 text-sunshine" /> {{ config('school.email') }}</p>
                    <p>{{ __('Sun – Thu · 8:00 AM – 4:00 PM') }}</p>
                </div>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-7xl flex-col justify-between gap-3 px-5 py-6 text-xs text-slate-400 sm:flex-row lg:px-8">
                <p>© {{ n(date('Y')) }} {{ config('school.name') }}. {{ __('All rights reserved.') }}</p>
                <div class="flex gap-5"><a href="{{ route('page', 'privacy') }}" class="hover:text-white">{{ __('Privacy Policy') }}</a><a href="{{ route('page', 'terms') }}" class="hover:text-white">{{ __('Terms & Conditions') }}</a></div>
            </div>
        </div>
    </footer>

    {{-- Mobile bottom navigation --}}
    <nav class="safe-bottom fixed inset-x-0 bottom-0 z-40 border-t border-slate-100 bg-white/95 backdrop-blur-xl lg:hidden">
        <div class="mx-auto grid max-w-lg grid-cols-5">
            @foreach ($links as [$route, $label, $pattern, $icon])
                <a href="{{ route($route) }}" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-extrabold {{ $active($pattern) ? 'text-brand' : 'text-slate-400' }}">
                    <span class="flex h-8 w-12 items-center justify-center rounded-full text-xl {{ $active($pattern) ? 'bg-blue-50' : '' }}"><x-icon :name="$icon" /></span>{{ __($label) }}
                </a>
            @endforeach
            <a href="{{ auth()->check() ? route('app.dashboard') : route('login') }}" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-extrabold {{ $active('login') ? 'text-brand' : 'text-slate-400' }}">
                <span class="flex h-8 w-12 items-center justify-center rounded-full text-xl {{ $active('login') ? 'bg-blue-50' : '' }}"><x-icon name="🔐" /></span>{{ auth()->check() ? __('Portal') : __('Login') }}
            </a>
        </div>
    </nav>
</body>
</html>
