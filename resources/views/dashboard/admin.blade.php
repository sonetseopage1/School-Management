@extends('layouts.app')
@section('title', __('Dashboard'))
@section('subtitle', dfmt(now(), 'l, d F Y'))
@section('hero', '1')
@section('content')
    <x-hero docked :title="auth()->user()->displayName()">
        <a href="{{ route('app.attendance.index') }}" class="hero-pill"><x-icon name="✅" class="text-base max-[375px]:hidden" /> <span>{{ __('Take attendance') }}</span></a>
        <a href="{{ route('app.notices.create') }}" class="hero-pill"><x-icon name="📢" class="text-base max-[375px]:hidden" /> <span>{{ __('New notice') }}</span></a>
        <a href="{{ route('app.students.create') }}" class="hero-pill"><x-icon name="🎓" class="text-base max-[375px]:hidden" /> <span>{{ __('Add student') }}</span></a>
    </x-hero>

    <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat icon="🎓" tone="blue" :label="__('Students')" :value="n($counts['students'])" :href="route('app.students.index')" />
        <x-stat icon="👩‍🏫" tone="orange" :label="__('Teachers')" :value="n($counts['teachers'])" :href="route('app.users.index', ['role' => 'teacher'])" />
        <x-stat icon="👨‍👩‍👧" tone="pink" :label="__('Guardians')" :value="n($counts['guardians'])" :href="route('app.users.index', ['role' => 'guardian'])" />
        <x-stat icon="🏫" tone="purple" :label="__('Classes')" :value="n($counts['classes'])" :href="route('app.classes.index')" />
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="flex items-center justify-between"><h2 class="flex items-center gap-2 font-black"><span class="ico-chip bg-emerald-50 text-emerald-600"><x-icon name="✅" /></span> {{ __("Today's attendance") }}</h2><a href="{{ route('app.attendance.report') }}" class="text-xs font-extrabold text-brand">{{ __('Report') }} →</a></div>
            @if ($attToday['taken'])
                <div class="mt-4 flex items-center gap-5">
                    <div class="relative flex h-24 w-24 shrink-0 items-center justify-center rounded-full" style="background: conic-gradient(#22c55e {{ $attToday['percent'] * 3.6 }}deg, #e2e8f0 0)">
                        <div class="flex h-[4.5rem] w-[4.5rem] items-center justify-center rounded-full bg-white text-xl font-black">{{ n($attToday['percent']) }}%</div>
                    </div>
                    <div class="grid flex-1 grid-cols-2 gap-2 text-sm font-bold">
                        <div class="rounded-xl bg-green-50 px-3 py-2 text-green-700">{{ __('Present') }}: {{ n($attToday['present']) }}</div>
                        <div class="rounded-xl bg-red-50 px-3 py-2 text-red-600">{{ __('Absent') }}: {{ n($attToday['absent']) }}</div>
                        <div class="rounded-xl bg-yellow-50 px-3 py-2 text-yellow-700">{{ __('Late') }}: {{ n($attToday['late']) }}</div>
                        <div class="rounded-xl bg-blue-50 px-3 py-2 text-blue-700">{{ __('Leave') }}: {{ n($attToday['leave']) }}</div>
                    </div>
                </div>
            @else
                <p class="mt-4 rounded-2xl bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ __("Attendance hasn't been taken today.") }} <a class="underline" href="{{ route('app.attendance.index') }}">{{ __('Take attendance') }}</a></p>
            @endif
        </div>

        <div class="card">
            <h2 class="flex items-center gap-2 font-black"><span class="ico-chip bg-blue-50 text-brand"><x-icon name="💰" /></span> {{ __('This month') }}</h2>
            <div class="mt-4 space-y-3 text-sm font-bold">
                <div class="flex items-center justify-between"><span class="flex items-center gap-2 text-slate-500"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-emerald-50 text-xs text-emerald-600">↓</span>{{ __('Collected') }}</span><span class="text-green-600">{{ money($month['collected']) }}</span></div>
                <div class="flex items-center justify-between"><span class="flex items-center gap-2 text-slate-500"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-red-50 text-xs text-red-500">↑</span>{{ __('Expenses') }}</span><span class="text-red-500">{{ money($month['expense']) }}</span></div>
                <div class="flex items-center justify-between border-t border-slate-100 pt-3"><span class="flex items-center gap-2 text-slate-500"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-blue-50 text-xs text-brand"><x-icon name="📊" /></span>{{ __('Balance') }}</span><span>{{ money($month['collected'] - $month['expense']) }}</span></div>
                <div class="flex items-center justify-between"><span class="flex items-center gap-2 text-slate-500"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-orange-50 text-xs text-orange-500"><x-icon name="🧾" /></span>{{ __('Total due') }}</span><span class="text-orange-500">{{ money($month['due']) }}</span></div>
            </div>
        </div>
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="flex items-center justify-between"><h2 class="flex items-center gap-2 font-black"><span class="ico-chip bg-rose-50 text-rose-500"><x-icon name="📢" /></span> {{ __('Latest notices') }}</h2><a href="{{ route('app.notices') }}" class="text-xs font-extrabold text-brand">{{ __('View all') }} →</a></div>
            <div class="mt-2">@include('partials.notice-list', ['notices' => $notices])</div>
        </div>
        <div class="space-y-3">
            @if (auth()->user()->isSuperAdmin())
            <x-stat icon="💬" tone="yellow" :label="__('Opinions awaiting approval')" :value="n($pendingOpinions)" :href="route('app.site.opinions')" />
            <x-stat icon="✉️" tone="red" :label="__('New inquiries')" :value="n($newInquiries)" :href="route('app.site.inquiries')" />
            @endif
            <div class="card !p-4">
                <h2 class="mb-3 flex items-center gap-2 font-black"><span class="ico-chip bg-violet-50 text-violet-600"><x-icon name="🏫" /></span> {{ __('Students by class') }}</h2>
                @php $max = max(1, $classes->max('students_count')); @endphp
                <div class="space-y-2">
                    @foreach ($classes as $c)
                        <div>
                            <div class="flex justify-between text-xs font-bold"><span>{{ $c->t('name') }}</span><span>{{ n($c->students_count) }}</span></div>
                            <div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-brand" style="width: {{ $c->students_count / $max * 100 }}%"></div></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
