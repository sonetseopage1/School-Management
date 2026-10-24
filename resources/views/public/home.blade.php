@extends('layouts.public')

@php
    $bn = app()->getLocale() === 'bn';
    $animals = [
        ['🦒', 'Gigi Giraffe', 'Reach for the stars!', 'orange'],
        ['🦁', 'Leo Lion', 'Be brave, be kind!', 'yellow'],
        ['🐯', 'Toby Tiger', 'Try something new!', 'red'],
        ['🐼', 'Penny Panda', 'Share and care!', 'green'],
        ['🦅', 'Eddie Eagle', 'Explore the world!', 'purple'],
    ];
    $palette = [
        'orange' => ['border-orange-100', 'bg-orange-50'],
        'yellow' => ['border-yellow-100', 'bg-yellow-50'],
        'red' => ['border-red-100', 'bg-red-50'],
        'green' => ['border-green-100', 'bg-green-50'],
        'purple' => ['border-purple-100', 'bg-purple-50'],
    ];
    $noticeColors = [['bg-red-50', 'text-red-500'], ['bg-blue-50', 'text-brand'], ['bg-green-50', 'text-green-600']];
@endphp

@section('content')
    {{-- Hero --}}
    <section id="home" class="relative overflow-hidden">
        <div class="absolute -left-24 top-20 h-72 w-72 rounded-full bg-yellow-100/70 blur-3xl"></div>
        <div class="absolute -right-20 bottom-0 h-80 w-80 rounded-full bg-blue-100/70 blur-3xl"></div>
        <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-5 py-12 lg:grid-cols-2 lg:px-8 lg:py-24">
            <div>
                <div class="mb-7 inline-flex items-center gap-2 rounded-full border border-green-100 bg-green-50 px-4 py-2 text-xs font-extrabold text-green-700">
                    <span class="h-2 w-2 rounded-full bg-green-500"></span>{{ __('A happy place to learn & grow') }}
                </div>
                <h1 class="max-w-2xl text-5xl font-black leading-[1.12] tracking-tight text-ink sm:text-6xl lg:text-[68px]">
                    {{ __('Little Steps,') }}<br>
                    <span class="relative inline-block text-brand">{{ __('Big Dreams!') }}
                        <svg class="absolute -bottom-3 left-0 w-full" viewBox="0 0 250 12" fill="none" aria-hidden="true"><path d="M4 8C65 1 171 1 245 7" stroke="#FFD75E" stroke-width="7" stroke-linecap="round"/></svg>
                    </span>
                </h1>
                <p class="mt-8 max-w-xl text-base leading-8 text-slate-500 sm:text-lg">{{ __('A nurturing school where curious minds explore, friendships blossom, and every child discovers their superpower.') }}</p>
                <div class="mt-9 flex flex-wrap gap-3">
                    <a href="{{ route('admission') }}" class="inline-flex items-center gap-3 rounded-2xl bg-brand px-7 py-4 font-extrabold text-white shadow-xl shadow-blue-200 transition hover:-translate-y-1 hover:bg-blue-700">{{ __('Explore Admissions') }} <span>→</span></a>
                    <a href="#about" class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-7 py-4 font-extrabold transition hover:border-brand hover:text-brand">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-yellow-100 text-xs">▶</span>{{ __('Discover Our School') }}
                    </a>
                </div>
                <div class="mt-10 flex items-center gap-4">
                    <div class="flex -space-x-3">
                        @foreach (['photo-1503454537195-1dcabb73ffb9', 'photo-1503919005314-30d93d07d823', 'photo-1516627145497-ae6968895b74'] as $p)
                            <img class="h-11 w-11 rounded-full border-4 border-white object-cover" src="https://images.unsplash.com/{{ $p }}?auto=format&fit=crop&w=100&q=80" alt="{{ __('Happy student') }}">
                        @endforeach
                    </div>
                    <div>
                        <div class="font-black text-ink">{{ n(max($stats['students'], 1200)) }}+ {{ __('Happy Learners') }}</div>
                        <div class="text-xs text-slate-500">{{ __('Loved by children & parents') }}</div>
                    </div>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-xl">
                <div class="absolute inset-7 rotate-6 rounded-[3rem] bg-sunshine"></div>
                <div class="absolute -left-3 top-12 z-10 flex h-16 w-16 -rotate-12 items-center justify-center rounded-2xl bg-white text-4xl shadow-soft">⭐</div>
                <div class="absolute -right-2 top-20 z-10 flex h-14 w-14 rotate-12 items-center justify-center rounded-2xl bg-white text-3xl shadow-soft">🌈</div>
                <div class="relative overflow-hidden rounded-[2.5rem] border-8 border-white bg-mint shadow-2xl">
                    <img class="h-[390px] w-full object-cover sm:h-[470px]" src="https://images.unsplash.com/photo-1503454537195-1dcabb73ffb9?auto=format&fit=crop&w=1000&q=85" alt="{{ __('A happy child enjoying school life') }}">
                    <div class="absolute inset-x-0 bottom-0 bg-linear-to-t from-ink/80 via-ink/30 to-transparent p-7 pt-24 text-white">
                        <div class="text-xs font-extrabold uppercase tracking-[.2em] text-yellow-300">Learn • Play • Shine</div>
                        <div class="mt-2 text-2xl font-black">{{ __('Every child is a little star ✨') }}</div>
                    </div>
                </div>
                <div class="absolute -bottom-6 -left-4 rounded-2xl bg-white p-4 shadow-xl sm:-left-10">
                    <div class="flex items-center gap-3">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-orange-100 text-2xl">🏆</div>
                        <div><div class="text-lg font-black">{{ n(15) }}+ {{ __('Years') }}</div><div class="text-xs text-slate-500">{{ __('Of educational excellence') }}</div></div>
                    </div>
                </div>
                <div class="absolute -bottom-6 -right-1 rotate-6 rounded-2xl bg-white px-5 py-4 shadow-xl sm:-right-5">
                    <div class="text-3xl">🎨 📚 🧩</div>
                    <div class="mt-1 text-center text-xs font-extrabold">{{ __('Learn through play') }}</div>
                </div>
            </div>
        </div>
    </section>

    {{-- Animal friends --}}
    <section class="relative overflow-hidden bg-[#F4F7FF] py-16">
        <div class="mx-auto max-w-7xl px-5 lg:px-8">
            <div class="text-center">
                <div class="text-xs font-black uppercase tracking-[.25em] text-brand">{{ __('Meet our little friends') }}</div>
                <h2 class="mt-3 text-3xl font-black sm:text-4xl">{{ __('Learning is a wild adventure!') }}</h2>
                <p class="mx-auto mt-3 max-w-xl text-slate-500">{{ __('Every day is full of stories, discoveries and wonderful new things.') }}</p>
            </div>
            <div class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($animals as $k => [$emoji, $name, $motto, $color])
                    <div class="animal-card rounded-3xl border {{ $palette[$color][0] }} bg-white p-5 text-center shadow-soft {{ $loop->last ? 'col-span-2 sm:col-span-1' : '' }}">
                        <div class="mx-auto flex h-28 items-center justify-center rounded-2xl {{ $palette[$color][1] }} text-7xl">{{ $emoji }}</div>
                        <h3 class="mt-4 font-black">{{ __($name) }}</h3>
                        <p class="mt-1 text-xs text-slate-400">{{ __($motto) }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Broadcast notices --}}
    <section id="notices" class="py-16">
        <div class="mx-auto max-w-7xl px-5 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="text-xs font-black uppercase tracking-[.25em] text-coral">{{ __('Stay in the loop') }}</div>
                    <h2 class="mt-3 text-3xl font-black sm:text-4xl">{{ __('Latest Notices & Updates') }}</h2>
                </div>
                <a href="{{ route('public.notices') }}" class="font-extrabold text-brand hover:underline">{{ __('View all notices →') }}</a>
            </div>
            <div class="mt-8 grid gap-4 md:grid-cols-3">
                @forelse ($notices->take(3) as $i => $notice)
                    @php [$bg, $fg] = $notice->is_important ? $noticeColors[0] : $noticeColors[($i % 2) + 1]; @endphp
                    <a href="{{ route('public.notice', $notice) }}" class="flex gap-4 rounded-3xl border border-slate-100 bg-white p-5 shadow-soft transition hover:-translate-y-1">
                        <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-2xl {{ $bg }} {{ $fg }}">
                            <span class="text-xl font-black">{{ n($notice->published_at->format('d')) }}</span>
                            <span class="text-[9px] font-black uppercase">{{ dfmt($notice->published_at, 'M') }}</span>
                        </div>
                        <div class="min-w-0">
                            <span class="rounded-full {{ $bg }} {{ $fg }} px-2 py-1 text-[10px] font-black">{{ $notice->is_important ? __('Important') : __(ucfirst($notice->category)) }}</span>
                            <h3 class="mt-2 font-black">{{ $notice->t('title') }}</h3>
                            <p class="mt-1 line-clamp-2 text-xs leading-5 text-slate-500">{{ \Illuminate\Support\Str::limit(strip_tags($notice->t('body')), 110) }}</p>
                        </div>
                    </a>
                @empty
                    <p class="col-span-3 rounded-3xl bg-slate-50 p-8 text-center text-slate-500">{{ __('No public notices right now.') }}</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- About --}}
    <section id="about" class="bg-[#FFF9E9] py-20">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-5 lg:grid-cols-2 lg:px-8">
            <div class="relative">
                <div class="absolute -left-3 -top-3 h-full w-full rounded-[2.5rem] border-2 border-dashed border-yellow-400"></div>
                <img class="relative h-[360px] w-full rounded-[2.5rem] object-cover shadow-xl sm:h-[440px]" src="https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&w=1000&q=85" alt="{{ __('Children learning together in a classroom') }}">
                <div class="absolute -bottom-5 right-5 rounded-2xl bg-white p-5 shadow-xl">
                    <div class="text-3xl font-black text-brand">{{ n(98) }}%</div>
                    <div class="text-xs font-bold text-slate-500">{{ __('Parent Satisfaction') }}</div>
                </div>
            </div>
            <div>
                <div class="text-xs font-black uppercase tracking-[.25em] text-orange-500">{{ __('A little about us') }}</div>
                <h2 class="mt-4 text-4xl font-black leading-tight sm:text-5xl">{{ __('More than a school, a second home.') }}</h2>
                <p class="mt-5 leading-8 text-slate-600">{{ __('We believe every child learns differently. Our caring teachers, joyful classrooms and engaging activities help children build confidence, creativity and a love for learning.') }}</p>
                <div class="mt-7 grid grid-cols-2 gap-4">
                    @foreach ([['💛', 'Caring Teachers', 'Personal attention'], ['🧠', 'Smart Learning', 'Skills for tomorrow'], ['🛡️', 'Safe Campus', 'Safety comes first'], ['🤝', 'Parent Partnership', 'Growing together']] as [$ic, $h, $s])
                        <div class="flex gap-3"><span class="text-2xl">{{ $ic }}</span><div><h3 class="font-black">{{ __($h) }}</h3><p class="mt-1 text-xs text-slate-500">{{ __($s) }}</p></div></div>
                    @endforeach
                </div>
                <a href="#facilities" class="mt-8 inline-flex items-center gap-2 font-extrabold text-brand">{{ __('Discover our approach →') }}</a>
            </div>
        </div>
    </section>

    {{-- Statistics --}}
    <section class="bg-brand py-12 text-white">
        <div class="mx-auto grid max-w-7xl grid-cols-2 gap-8 px-5 text-center md:grid-cols-4 lg:px-8">
            <div><div class="text-4xl font-black sm:text-5xl">{{ n(number_format(max($stats['students'], 1))) }}+</div><div class="mt-2 text-sm text-blue-100">{{ __('Happy Students') }}</div></div>
            <div><div class="text-4xl font-black sm:text-5xl">{{ n(max($stats['teachers'], 1)) }}+</div><div class="mt-2 text-sm text-blue-100">{{ __('Expert Teachers') }}</div></div>
            <div><div class="text-4xl font-black sm:text-5xl">{{ n(max($stats['classes'], 1)) }}+</div><div class="mt-2 text-sm text-blue-100">{{ __('Classes') }}</div></div>
            <div><div class="text-4xl font-black sm:text-5xl">{{ n(15) }}+</div><div class="mt-2 text-sm text-blue-100">{{ __('Years of Excellence') }}</div></div>
        </div>
    </section>

    {{-- Facilities --}}
    <section id="facilities" class="py-20">
        <div class="mx-auto max-w-7xl px-5 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <div class="text-xs font-black uppercase tracking-[.25em] text-brand">{{ __('Our facilities') }}</div>
                <h2 class="mt-3 text-3xl font-black sm:text-4xl">{{ __('Everything your child needs to shine') }}</h2>
                <p class="mt-4 leading-7 text-slate-500">{{ __('A thoughtfully designed environment for learning, growing, and discovering new possibilities.') }}</p>
            </div>
            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['📚', 'bg-blue-50', 'Smart Classrooms', 'Interactive lessons, creative activities and age-appropriate learning resources.'],
                    ['🌳', 'bg-green-50', 'Play & Explore', 'Outdoor play, teamwork and fun activities that build healthy habits.'],
                    ['🧪', 'bg-purple-50', 'Creative Learning', 'Art, science, reading and hands-on projects that inspire young minds.'],
                    ['🚌', 'bg-yellow-50', 'Safe Transport', 'Organized school transport and a focus on student safety.'],
                    ['💻', 'bg-pink-50', 'Smart School Portal', 'Track attendance, exam results, notices and fees in one place.'],
                    ['💬', 'bg-orange-50', 'Parent Communication', 'Stay connected with teachers through messages, updates and feedback.'],
                ] as [$ic, $bg, $h, $d])
                    <article class="rounded-3xl border border-slate-100 p-7 transition hover:-translate-y-1 hover:shadow-soft">
                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl {{ $bg }} text-3xl">{{ $ic }}</div>
                        <h3 class="mt-5 text-xl font-black">{{ __($h) }}</h3>
                        <p class="mt-2 text-sm leading-7 text-slate-500">{{ __($d) }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Portal login --}}
    <section id="portal" class="bg-[#F4F7FF] py-20">
        <div class="mx-auto max-w-7xl px-5 lg:px-8">
            <div class="text-center">
                <div class="text-xs font-black uppercase tracking-[.25em] text-brand">{{ __('One school, one smart system') }}</div>
                <h2 class="mt-3 text-3xl font-black sm:text-4xl">{{ __('Welcome to your school portal') }}</h2>
                <p class="mt-3 text-slate-500">{{ __('Choose your account type to access your dedicated dashboard.') }}</p>
            </div>
            <div class="mt-10 grid grid-cols-2 gap-4 sm:gap-5 lg:grid-cols-5">
                @foreach ([
                    ['admin', '🛡️', 'bg-blue-50', 'Admin', 'Manage the entire school'],
                    ['accounts', '💰', 'bg-green-50', 'Accounts', 'Fees, expenses & reports'],
                    ['teacher', '👩‍🏫', 'bg-orange-50', 'Teacher', 'Attendance, exams & notes'],
                    ['guardian', '👨‍👩‍👧', 'bg-pink-50', 'Guardian', "Track your child's progress"],
                    ['student', '🎒', 'bg-purple-50', 'Student', 'Lessons, results & homework'],
                ] as [$role, $ic, $bg, $h, $d])
                    <a href="{{ route('login', ['role' => $role]) }}" class="group rounded-3xl border border-slate-100 bg-white p-5 text-center shadow-soft transition hover:-translate-y-2 hover:border-brand sm:p-6 {{ $loop->last ? 'col-span-2 lg:col-span-1' : '' }}">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl {{ $bg }} text-3xl">{{ $ic }}</div>
                        <h3 class="mt-4 font-black">{{ __($h) }}</h3>
                        <p class="mt-2 text-xs leading-5 text-slate-500">{{ __($d) }}</p>
                        <div class="mt-4 text-sm font-extrabold text-brand">{{ __('Login') }} ↗</div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Teachers --}}
    <section id="teachers" class="py-20">
        <div class="mx-auto max-w-7xl px-5 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="text-xs font-black uppercase tracking-[.25em] text-coral">{{ __('Meet our team') }}</div>
                    <h2 class="mt-3 text-3xl font-black sm:text-4xl">{{ __('Teachers who inspire') }}</h2>
                    <p class="mt-3 text-slate-500">{{ __('Kind hearts, brilliant minds and a passion for teaching.') }}</p>
                </div>
                <a href="{{ route('teachers') }}" class="font-extrabold text-brand hover:underline">{{ __('Meet all teachers →') }}</a>
            </div>
            <div class="mt-9 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                @foreach ($teachers as $p)
                    @include('public.partials.teacher-card', ['p' => $p])
                @endforeach
            </div>
        </div>
    </section>

    {{-- Gallery --}}
    @if ($gallery->count())
    <section id="gallery" class="bg-[#F4F7FF] py-20">
        <div class="mx-auto max-w-7xl px-5 lg:px-8">
            <div class="text-center">
                <div class="text-xs font-black uppercase tracking-[.25em] text-brand">{{ __('Little moments, big memories') }}</div>
                <h2 class="mt-3 text-3xl font-black sm:text-4xl">{{ __('A peek into school life') }}</h2>
            </div>
            <div class="mt-10 grid auto-rows-[160px] grid-cols-2 gap-3 md:auto-rows-[220px] md:grid-cols-4 md:gap-4">
                @foreach ($gallery as $g)
                    <div class="group relative overflow-hidden rounded-3xl {{ $loop->first ? 'col-span-2 row-span-2' : '' }}">
                        <img class="h-full w-full object-cover transition duration-500 group-hover:scale-105" src="{{ media($g->image) }}" alt="{{ $g->t('title') }}" loading="lazy">
                        @if ($loop->first && $g->t('title'))
                            <div class="absolute inset-x-0 bottom-0 bg-linear-to-t from-black/70 to-transparent p-5 pt-16 text-white"><div class="text-xl font-black">{{ $g->t('title') }}</div></div>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="mt-7 text-center"><a href="{{ route('gallery') }}" class="inline-flex rounded-xl border border-brand px-6 py-3 font-extrabold text-brand transition hover:bg-brand hover:text-white">{{ __('Explore full gallery →') }}</a></div>
        </div>
    </section>
    @endif

    {{-- Opinions --}}
    @if ($opinions->count())
    <section id="testimonials" class="py-20">
        <div class="mx-auto max-w-7xl px-5 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <div class="text-xs font-black uppercase tracking-[.25em] text-orange-500">{{ __('Words from our families') }}</div>
                <h2 class="mt-3 text-3xl font-black sm:text-4xl">{{ __('Parents are part of our family') }}</h2>
            </div>
            <div class="mt-10 grid gap-5 md:grid-cols-3">
                @foreach ($opinions as $o)
                    @php $bgs = ['bg-[#FFF8E8]', 'bg-[#EAF8F0]', 'bg-[#F2EDFF]']; @endphp
                    <article class="rounded-3xl {{ $bgs[$loop->index % 3] }} p-7">
                        <div class="text-xl tracking-widest text-yellow-500">{{ str_repeat('★', $o->rating) }}<span class="text-yellow-200">{{ str_repeat('★', 5 - $o->rating) }}</span></div>
                        <p class="mt-5 leading-7 text-slate-600">“{{ $o->body }}”</p>
                        <div class="mt-6 flex items-center gap-3">
                            <img src="{{ $o->user->avatarUrl() }}" class="h-11 w-11 rounded-full object-cover" alt="">
                            <div><div class="font-black">{{ $o->user->displayName() }}</div><div class="text-xs text-slate-500">{{ $o->user->role === 'teacher' ? __('Teacher') : __('Guardian') }}</div></div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- Admission CTA --}}
    <section id="admission" class="px-5 pb-20 pt-4 lg:px-8">
        <div class="relative mx-auto max-w-7xl overflow-hidden rounded-[2.5rem] bg-ink px-6 py-14 text-center text-white sm:px-14 sm:py-20">
            <div class="absolute -right-10 -top-16 h-56 w-56 rounded-full bg-brand/40 blur-2xl"></div>
            <div class="absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-orange-400/20 blur-2xl"></div>
            <div class="relative">
                <div class="text-5xl">🎒 🌟 🎈</div>
                <h2 class="mx-auto mt-6 max-w-3xl text-3xl font-black sm:text-5xl">{{ __('Give your little star a bright beginning!') }}</h2>
                <p class="mx-auto mt-5 max-w-xl leading-7 text-slate-300">{{ __('Join a community where children feel safe, valued and excited to learn every day.') }}</p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('admission') }}" class="rounded-2xl bg-sunshine px-7 py-4 font-black text-ink transition hover:bg-yellow-300">{{ __('Apply for Admission →') }}</a>
                    <a href="#contact" class="rounded-2xl border border-white/30 px-7 py-4 font-black text-white transition hover:bg-white/10">{{ __('Talk to Us') }}</a>
                </div>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    @if ($faqs->count())
    <section id="faq" class="bg-[#F4F7FF] py-20">
        <div class="mx-auto grid max-w-7xl gap-10 px-5 lg:grid-cols-5 lg:px-8">
            <div class="lg:col-span-2">
                <div class="text-xs font-black uppercase tracking-[.25em] text-brand">{{ __('Got questions?') }}</div>
                <h2 class="mt-3 text-3xl font-black sm:text-4xl">{{ __('Frequently asked questions') }}</h2>
                <p class="mt-4 leading-7 text-slate-500">{{ __('Find quick answers about admission, school life and our online portal.') }}</p>
                <div class="mt-7 rounded-3xl bg-white p-5 shadow-soft"><div class="text-3xl">💌</div><h3 class="mt-3 font-black">{{ __('Still curious?') }}</h3><p class="mt-2 text-sm text-slate-500">{{ __('Our team is happy to help.') }}</p><a href="#contact" class="mt-4 inline-block font-extrabold text-brand">{{ __('Contact us →') }}</a></div>
            </div>
            <div class="space-y-3 lg:col-span-3">
                @include('public.partials.faq-list', ['faqs' => $faqs])
            </div>
        </div>
    </section>
    @endif

    {{-- Contact --}}
    <section id="contact" class="py-20">
        <div class="mx-auto grid max-w-7xl gap-12 px-5 lg:grid-cols-2 lg:px-8">
            <div>
                <div class="text-xs font-black uppercase tracking-[.25em] text-brand">{{ __("We'd love to hear from you") }}</div>
                <h2 class="mt-3 text-4xl font-black">{{ __("Let's start a conversation") }}</h2>
                <p class="mt-4 max-w-lg leading-7 text-slate-500">{{ __('Have a question about admissions, classes or school facilities? Send us a message.') }}</p>
                <div class="mt-8 space-y-5">
                    <div class="flex items-center gap-4"><div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-xl">📍</div><div><div class="font-black">{{ __('Visit our campus') }}</div><div class="mt-1 text-sm text-slate-500">{{ $bn ? config('school.address_bn') : config('school.address') }}</div></div></div>
                    <div class="flex items-center gap-4"><div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-green-50 text-xl">📞</div><div><div class="font-black">{{ __('Call the school office') }}</div><div class="mt-1 text-sm text-slate-500">{{ config('school.phone') }}</div></div></div>
                    <div class="flex items-center gap-4"><div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-orange-50 text-xl">✉️</div><div><div class="font-black">{{ __('Email us') }}</div><div class="mt-1 text-sm text-slate-500">{{ config('school.email') }}</div></div></div>
                </div>
            </div>
            @include('public.partials.contact-form')
        </div>
    </section>
@endsection
