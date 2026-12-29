@extends('layouts.app')
@section('title', __('Dashboard'))
@section('subtitle', dfmt(now(), 'l, d F Y'))
@section('hero', '1')
@section('content')
    <x-hero docked :title="auth()->user()->displayName()">
        <a href="{{ route('app.attendance.index') }}" class="hero-pill"><x-icon name="✅" class="text-base max-[375px]:hidden" /> <span>{{ __('Take attendance') }}</span></a>
        <a href="{{ route('app.notices.create') }}" class="hero-pill"><x-icon name="📢" class="text-base max-[375px]:hidden" /> <span>{{ __('Send notification') }}</span></a>
        <a href="{{ route('app.messages.new') }}" class="hero-pill"><x-icon name="💌" class="text-base max-[375px]:hidden" /> <span>{{ __('New message') }}</span></a>
    </x-hero>

    <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat icon="✅" tone="green" :label="__('Present today')" :value="$attToday['taken'] ? n($attToday['percent']).'%' : '—'" :href="route('app.attendance.index')" />
        <x-stat icon="💌" tone="pink" :label="__('Unread messages')" :value="n(auth()->user()->unreadMessages())" :href="route('app.messages')" />
        <x-stat icon="📝" tone="purple" :label="__('Exams')" :value="n($exams->count())" :href="route('app.exams.index')" />
        <x-stat icon="📚" tone="orange" :label="__('Study Resources')" :value="n($resources->count())" :href="route('app.resources.index')" />
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <div class="card">
            <h2 class="font-black">🏫 {{ __('My sections') }}</h2>
            <div class="mt-3 grid gap-2">
                @forelse ($sections as $s)
                    <a href="{{ route('app.attendance.index', ['class' => $s->school_class_id, 'section' => $s->id]) }}" class="flex items-center justify-between rounded-2xl bg-slate-50 p-4 hover:bg-blue-50">
                        <div><div class="font-black">{{ $s->schoolClass->t('name') }} — {{ $s->name }}</div><div class="text-xs text-slate-500">{{ n($s->students_count) }} {{ __('students') }}</div></div>
                        <span class="text-sm font-extrabold text-brand">{{ __('Attendance') }} →</span>
                    </a>
                @empty
                    <p class="text-sm text-slate-400">{{ __('You are not assigned as class teacher yet.') }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($classes->take(6) as $c)<a href="{{ route('app.attendance.index', ['class' => $c->id]) }}" class="btn-soft btn-sm">{{ $c->t('name') }}</a>@endforeach
                    </div>
                @endforelse
            </div>
        </div>
        <div class="card">
            <div class="flex items-center justify-between"><h2 class="font-black">📚 {{ __('Study Resources') }}</h2><a href="{{ route('app.resources.index') }}" class="text-xs font-extrabold text-brand">{{ __('View all') }} →</a></div>
            <div class="mt-3 divide-y divide-slate-100">
                @forelse ($resources as $resource)
                    <a href="{{ route('app.resources.show', $resource) }}" class="block py-3"><div class="font-bold">{{ $resource->title }}</div><div class="text-xs text-slate-400">@if ($resource->category){{ $resource->category->t('name') }} · @endif{{ dfmt($resource->created_at) }}</div></a>
                @empty
                    <p class="py-4 text-center text-sm text-slate-400">{{ __('Nothing has been shared with you yet.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
    <div class="card mt-5">
        <h2 class="font-black">📢 {{ __('Latest notices') }}</h2>
        @include('partials.notice-list', ['notices' => $notices])
    </div>
@endsection
