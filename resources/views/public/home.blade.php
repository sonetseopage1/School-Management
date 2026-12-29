@extends('layouts.public')

@php
    $results = auth()->check() ? route('app.dashboard') : route('login', ['role' => 'student']);
    $asset = fn (string $name) => asset("images/landing/{$name}.jpg");
@endphp

@section('content')
    {{-- Hero --}}
    <section id="home" class="relative overflow-hidden bg-brand text-white">
        <div class="relative pt-16 lg:absolute lg:bottom-0 lg:right-0 lg:top-18 lg:w-[72%] lg:max-w-240 lg:pt-0">
            <img src="{{ $hero->imageUrl() }}" alt="{{ __('Students in uniform in front of the campus') }}" class="h-64 w-full object-cover object-top sm:h-96 lg:h-full lg:object-right-top">
            <div class="absolute inset-0 hidden bg-linear-to-r from-brand via-transparent via-25% to-transparent lg:block"></div>
            <div class="absolute inset-x-0 top-0 hidden h-24 bg-linear-to-b from-brand to-transparent lg:block"></div>
        </div>

        <div class="relative mx-auto flex max-w-7xl px-5 pb-24 pt-8 lg:min-h-150 lg:items-center lg:px-8 lg:pt-24">
            <div class="max-w-xl">
                <p class="max-w-xs text-sm font-medium uppercase leading-6 tracking-wide">{{ __('A premier educational institution in Bangladesh') }}</p>
                <h1 class="mt-3 text-4xl font-extrabold leading-tight sm:text-6xl">
                    {{ __('Shaping Bright') }}
                    <span class="hand block text-5xl text-sunshine sm:text-7xl">{{ __('Futures Together') }}</span>
                </h1>
                <svg viewBox="0 0 200 12" class="ml-40 h-3 w-48 text-sunshine" fill="none" aria-hidden="true"><path d="M3 9C60 3 130 2 197 5" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>
                <p class="mt-5 max-w-md text-base leading-7">{{ __('Quality education, modern facilities and dedicated teachers to help you achieve your dreams.') }}</p>
                <div class="mt-8 flex flex-wrap items-center gap-6">
                    <a href="{{ route('admission') }}" class="rounded-full bg-sunshine px-7 py-3.5 text-sm font-bold text-brand transition hover:brightness-105">{{ __('Get Admission') }} →</a>
                    <a href="{{ route('gallery') }}" class="group flex items-center gap-3 text-sm font-semibold">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full border-2 border-sunshine text-sunshine transition group-hover:bg-sunshine group-hover:text-brand">▶</span>{{ __('Watch Our School') }}
                    </a>
                </div>
            </div>
        </div>

        <svg class="absolute inset-x-0 -bottom-px h-16 w-full lg:h-20" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 40C180 0 420 10 640 45s480 40 800-25v60H0z" fill="#fff"/>
            <path d="M900 72c200-5 380-25 540-62" fill="none" stroke="#FFD25A" stroke-width="2"/>
        </svg>
    </section>

    {{-- Academic programs --}}
    <section id="programs" class="relative z-10 -mt-6 px-4 lg:px-8">
        <div class="mx-auto grid max-w-6xl gap-5 rounded-3xl bg-white p-6 shadow-panel lg:grid-cols-[250px_1fr] lg:p-8">
            <div>
                <div class="eyebrow">{{ __('Our Academic Programs') }}</div>
                <h2 class="mt-3 text-3xl font-extrabold leading-tight text-brand">{{ __('Programs for Every Stage') }}</h2>
                <p class="mt-3 text-sm leading-6">{{ __('A structured academic journey from Class 6 to HSC.') }}</p>
                <a href="{{ route('admission') }}" class="mt-5 inline-flex rounded-full bg-brand px-6 py-2.5 text-xs font-bold text-white">{{ __('Explore All') }} →</a>
            </div>
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ([
                    ['📚', __('Class').' '.n('6 – 8'), 'Build a Strong Foundation', false],
                    ['🎓', __('Class').' '.n('9 – 10'), 'Aim Higher', false],
                    ['🔬', __('Class').' '.n('11 – 12'), 'Go Beyond Limits', false],
                    ['🏆', __('HSC Preparation'), 'Achieve Excellence', true],
                ] as [$icon, $title, $text, $gold])
                    <a href="{{ route('admission') }}" class="group flex flex-col items-center rounded-2xl border border-white bg-linear-to-b p-4 text-center shadow-panel transition hover:-translate-y-1 {{ $gold ? 'from-white to-amber-50' : 'from-white to-blue-50' }}">
                        <span class="flex h-16 w-16 items-center justify-center rounded-full text-3xl {{ $gold ? 'bg-amber-50 text-amber-500' : 'bg-blue-50 text-brand' }}"><x-icon :name="$icon" /></span>
                        <h3 class="mt-4 font-bold text-brand">{{ $title }}</h3>
                        <p class="mt-2 grow text-xs leading-5">{{ __($text) }}</p>
                        <span class="mt-2 flex h-6 w-6 items-center justify-center self-end rounded-full text-xs text-white transition {{ $gold ? 'bg-amber-300' : 'bg-blue-200 group-hover:bg-brand' }}">→</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Why choose us --}}
    <section id="why" class="scroll-mt-20 px-4 pt-5 lg:px-8">
        <div class="mx-auto grid max-w-6xl gap-6 rounded-3xl bg-linear-to-r from-brand via-brand to-blue-700 p-6 text-white lg:grid-cols-[250px_1fr] lg:p-8">
            <div>
                <div class="eyebrow text-white!">{{ __('Why Choose Us?') }}</div>
                <h2 class="mt-3 text-3xl font-extrabold leading-tight">{{ __('The Right Place for Your') }} <span class="text-sunshine">{{ __('Growth') }}</span></h2>
                <p class="mt-3 text-sm leading-6 text-blue-100">{{ __('We are committed to providing world-class education in Bangladesh.') }}</p>
                <a href="{{ route('teachers') }}" class="mt-5 inline-flex rounded-full bg-sunshine px-6 py-2.5 text-xs font-bold text-brand">{{ __('Learn More') }} →</a>
            </div>
            <div class="grid grid-cols-2 gap-y-8 lg:grid-cols-4 lg:divide-x lg:divide-white/20">
                @foreach ([
                    ['🎖️', 'Experienced Faculty Team', 'Learn from the best'],
                    ['🏫', 'Modern Campus', 'An inspiring environment'],
                    ['💻', 'Smart Learning System', 'Learn smarter'],
                    ['🏆', 'Excellent Results', 'A legacy of success'],
                ] as [$icon, $title, $text])
                    <div class="px-3 text-center">
                        <div class="text-4xl text-sunshine"><x-icon :name="$icon" /></div>
                        <h3 class="mx-auto mt-3 max-w-36 font-bold leading-snug">{{ __($title) }}</h3>
                        <p class="mt-2 text-xs text-blue-100">{{ __($text) }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Campus & facilities (managed under Portal → Campus) --}}
    @php
        $videoId = $campus->youtubeId();
        $photo = $campus->image ? media($campus->image) : ($videoId ? "https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg" : null);
    @endphp
    <section id="campus" class="scroll-mt-20 px-4 py-6 lg:px-8">
        <div class="mx-auto grid max-w-6xl items-center gap-8 lg:grid-cols-[1.4fr_1fr]">
            @if ($photo)
                <div id="campusMedia" class="relative aspect-video overflow-hidden rounded-3xl bg-brand shadow-panel">
                    <img src="{{ $photo }}" alt="{{ $campus->t('badge') ?: __('Green, spacious and modern campus') }}" class="h-full w-full object-cover" loading="lazy">
                    @if ($videoId)
                        <button type="button" data-video="{{ $videoId }}" aria-label="{{ __('Play video') }}" class="absolute left-1/2 top-1/2 flex h-16 w-16 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white/95 pl-1 text-2xl text-brand shadow-xl transition hover:scale-110"
                            onclick="const f = document.createElement('iframe'); f.src = 'https://www.youtube-nocookie.com/embed/' + this.dataset.video + '?autoplay=1&rel=0'; f.title = this.getAttribute('aria-label'); f.allow = 'autoplay; encrypted-media; picture-in-picture'; f.allowFullscreen = true; f.className = 'absolute inset-0 h-full w-full'; document.getElementById('campusMedia').replaceChildren(f)">▶</button>
                    @endif
                    <span class="pointer-events-none absolute bottom-4 left-4 flex max-w-[90%] items-center gap-2 rounded-full bg-brand/95 px-4 py-2 text-xs font-bold text-white">
                        <x-icon name="📍" class="text-base text-sunshine" />{{ $campus->t('badge') ?: __('Green, spacious and modern campus') }}
                    </span>
                </div>
            @else
                <a href="{{ route('gallery') }}" class="block overflow-hidden rounded-3xl shadow-panel">
                    <img src="{{ $asset('campus') }}" alt="{{ __('Green, spacious and modern campus') }}" class="aspect-548/195 w-full object-cover transition duration-500 hover:scale-105" loading="lazy">
                </a>
            @endif
            <div>
                <div class="eyebrow">{{ __('Campus & Facilities') }}</div>
                <h2 class="mt-3 text-3xl font-extrabold leading-tight text-brand">{{ $campus->t('title') ?: __('A World-Class Learning Environment') }}</h2>
                <p class="mt-3 text-sm leading-6">{{ $campus->t('description') ?: __('From smart classrooms to modern labs, every facility is designed for your holistic development.') }}</p>
                @if ($facilities->count())
                    <div class="mt-4 grid grid-cols-4 gap-3">
                        @foreach ($facilities as $facility)
                            <figure class="text-center">
                                <img src="{{ media($facility->image, asset('images/placeholder.svg')) }}" alt="{{ $facility->t('title') }}" class="aspect-86/55 w-full rounded-xl object-cover" loading="lazy">
                                <figcaption class="mt-2 text-[11px] font-semibold">{{ $facility->t('title') }}</figcaption>
                            </figure>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Notices --}}
    @if ($notices->count())
    <section id="notices" class="px-5 py-10 lg:px-8">
        <div class="mx-auto max-w-6xl">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="eyebrow">{{ __('Stay in the loop') }}</div>
                    <h2 class="mt-3 text-3xl font-extrabold text-brand">{{ __('Latest Notices & Updates') }}</h2>
                </div>
                <a href="{{ route('public.notices') }}" class="rounded-full bg-brand px-6 py-2.5 text-xs font-bold text-white">{{ __('View all notices →') }}</a>
            </div>
            <div class="mt-6 grid gap-4 md:grid-cols-3">
                @foreach ($notices as $notice)
                    <a href="{{ route('public.notice', $notice) }}" class="flex gap-4 rounded-2xl border border-slate-100 bg-white p-5 shadow-panel transition hover:-translate-y-1">
                        <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl {{ $notice->is_important ? 'bg-sunshine text-brand' : 'bg-blue-50 text-brand' }}">
                            <span class="text-xl font-extrabold">{{ n($notice->published_at->format('d')) }}</span>
                            <span class="text-[10px] font-bold uppercase">{{ dfmt($notice->published_at, 'M') }}</span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold uppercase text-slate-500">{{ $notice->is_important ? __('Important') : __(ucfirst($notice->category)) }}</span>
                            <h3 class="mt-1 font-bold text-brand">{{ $notice->t('title') }}</h3>
                            <p class="mt-1 line-clamp-2 text-xs leading-5 text-slate-500">{{ \Illuminate\Support\Str::limit(strip_tags($notice->t('body')), 110) }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- Achievements --}}
    <section id="achievements" class="relative overflow-hidden bg-linear-to-r from-white via-cream to-white">
        <img src="{{ $asset('graduation') }}" alt="" class="absolute inset-y-0 right-0 hidden h-full w-72 object-cover mask-[linear-gradient(to_right,transparent,black_35%)] xl:block" loading="lazy">
        <div class="relative mx-auto grid max-w-7xl gap-6 px-5 py-8 lg:grid-cols-[260px_1fr] lg:px-8 xl:pr-72">
            <div>
                <div class="eyebrow">{{ __('Our Achievements') }}</div>
                <h2 class="mt-3 text-3xl font-extrabold leading-tight text-brand">{{ __('A Legacy of Excellence') }}</h2>
                <p class="mt-3 text-sm leading-6">{{ __('Consistent success, year after year, with outstanding results in SSC & HSC.') }}</p>
                <a href="{{ $results }}" class="mt-4 inline-flex rounded-full bg-brand px-6 py-2.5 text-xs font-bold text-white">{{ __('View Results') }} →</a>
            </div>
            <div class="grid items-center gap-6 sm:grid-cols-3 sm:divide-x sm:divide-slate-200">
                @foreach ([
                    ['🏆', n(98).'%+', 'Board Result (Last Year)'],
                    ['⭐', __('Top Position'), 'in the Region'],
                    ['👥', __('Thousands'), 'of Successful Alumni'],
                ] as [$icon, $title, $text])
                    <div class="px-3 text-center">
                        <div class="text-4xl text-amber-500"><x-icon :name="$icon" /></div>
                        <div class="mt-3 text-lg font-extrabold text-brand">{{ $title }}</div>
                        <div class="mt-1 text-sm">{{ __($text) }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Teachers --}}
    @if ($teachers->count())
    <section id="teachers" class="bg-slate-50 px-5 py-10 lg:px-8">
        <div class="mx-auto max-w-6xl">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="eyebrow">{{ __('Meet our team') }}</div>
                    <h2 class="mt-3 text-3xl font-extrabold text-brand">{{ __('Teachers who inspire') }}</h2>
                </div>
                <a href="{{ route('teachers') }}" class="rounded-full bg-brand px-6 py-2.5 text-xs font-bold text-white">{{ __('Meet all teachers →') }}</a>
            </div>
            <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ($teachers as $p)
                    @include('public.partials.teacher-card', ['p' => $p])
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- Gallery --}}
    @if ($gallery->count())
    <section id="gallery" class="px-5 py-10 lg:px-8">
        <div class="mx-auto max-w-6xl">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="eyebrow">{{ __('Campus life') }}</div>
                    <h2 class="mt-3 text-3xl font-extrabold text-brand">{{ __('A peek into school life') }}</h2>
                </div>
                <a href="{{ route('gallery') }}" class="rounded-full bg-brand px-6 py-2.5 text-xs font-bold text-white">{{ __('Explore full gallery →') }}</a>
            </div>
            <div class="mt-6 grid auto-rows-[150px] grid-cols-2 gap-3 md:auto-rows-[190px] md:grid-cols-4">
                @foreach ($gallery as $g)
                    <figure class="group relative overflow-hidden rounded-2xl {{ $loop->first ? 'col-span-2 row-span-2' : '' }}">
                        <img class="h-full w-full object-cover transition duration-500 group-hover:scale-105" src="{{ media($g->image, asset('images/placeholder.svg')) }}" alt="{{ $g->t('title') }}" loading="lazy">
                        @if ($g->t('title'))
                            <figcaption class="absolute inset-x-0 bottom-0 bg-linear-to-t from-brand/90 to-transparent p-3 pt-10 text-sm font-bold text-white">{{ $g->t('title') }}</figcaption>
                        @endif
                    </figure>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- Testimonials: opinions approved by the admin --}}
    @if ($opinions->count())
    <section id="testimonials" class="px-5 py-8 lg:px-8">
        <div class="mx-auto grid max-w-6xl items-center gap-6 lg:grid-cols-[320px_1fr]">
            <div>
                <div class="eyebrow">{{ __('What Our Guardians Say') }}</div>
                <h2 class="mt-3 text-2xl font-extrabold text-brand">{{ __('Real Stories. Real Inspiration.') }}</h2>
                <p class="mt-2 text-sm">{{ __('Hear from our families about their journey with us.') }}</p>
                <a href="{{ route('contact') }}" class="mt-4 inline-flex rounded-full bg-brand px-6 py-2.5 text-xs font-bold text-white">{{ __('Talk to Us') }} →</a>
            </div>
            <div class="flex min-w-0 items-center gap-3">
                <div id="stories" class="no-scrollbar flex grow snap-x snap-mandatory gap-4 overflow-x-auto scroll-smooth py-2">
                    @foreach ($opinions as $o)
                        <article class="flex w-full shrink-0 snap-start gap-4 rounded-2xl border border-slate-100 bg-white p-4 md:w-[calc(50%-0.5rem)]">
                            <img src="{{ $o->user->avatarUrl() }}" alt="" class="h-16 w-16 shrink-0 rounded-full object-cover">
                            <div>
                                <p class="text-sm italic leading-6">“{{ $o->body }}”</p>
                                <div class="mt-2 text-xs font-bold text-brand">{{ $o->user->displayName() }}</div>
                                <div class="text-xs text-slate-500">{{ $o->user->role === 'teacher' ? __('Teacher') : __('Guardian') }}</div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="hidden gap-3 sm:flex">
                    @foreach ([[-1, '‹', 'Previous'], [1, '›', 'Next']] as [$direction, $arrow, $label])
                        <button type="button" aria-label="{{ __($label) }}" onclick="const s = document.getElementById('stories'); s.scrollBy({ left: {{ $direction }} * s.clientWidth / 2 })" class="flex h-10 w-10 items-center justify-center rounded-full bg-white text-xl font-bold text-brand shadow-panel hover:bg-sunshine">{{ $arrow }}</button>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
    @endif

    {{-- FAQ --}}
    @if ($faqs->count())
    <section id="faq" class="bg-slate-50 px-5 py-10 lg:px-8">
        <div class="mx-auto grid max-w-6xl gap-8 lg:grid-cols-[320px_1fr]">
            <div>
                <div class="eyebrow">{{ __('Got questions?') }}</div>
                <h2 class="mt-3 text-3xl font-extrabold text-brand">{{ __('Frequently asked questions') }}</h2>
                <p class="mt-3 text-sm leading-6">{{ __('Find quick answers about admission, school life and our online portal.') }}</p>
            </div>
            <div class="space-y-3">
                @include('public.partials.faq-list', ['faqs' => $faqs])
            </div>
        </div>
    </section>
    @endif

    @include('public.partials.contact-section')

    {{-- Admission call to action --}}
    <section class="px-4 pb-4 lg:px-8">
        <div class="relative mx-auto flex max-w-6xl flex-col items-center gap-5 overflow-hidden rounded-3xl bg-brand px-6 py-6 text-center text-white md:flex-row md:text-left lg:px-10">
            <svg viewBox="0 0 24 24" class="h-14 w-14 shrink-0 text-sunshine" fill="currentColor" aria-hidden="true"><path d="M22 2 2 10.500l6.500 2.500L18 6l-7.500 8.500V21l3.500-4.500 4.500 2z"/></svg>
            <div class="relative grow">
                <h2 class="text-xl font-bold">{{ __('Ready to take the next step?') }}</h2>
                <p class="mt-1 text-sm text-blue-100">{{ __('Join :school and be a part of our success story.', ['school' => app()->getLocale() === 'bn' ? config('school.name_bn') : config('school.name')]) }}</p>
            </div>
            <a href="{{ route('admission') }}" class="relative shrink-0 rounded-full bg-sunshine px-8 py-3.5 text-sm font-bold text-brand md:mr-36">{{ __('Apply for Admission') }} →</a>
            <img src="{{ $asset('monument') }}" alt="" class="absolute bottom-0 right-0 hidden h-full w-40 object-cover mask-[linear-gradient(to_right,transparent,black_30%)] md:block" loading="lazy">
        </div>
    </section>
@endsection
