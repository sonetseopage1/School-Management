@extends('layouts.app')
@section('title', __('Dashboard'))
@section('subtitle', dfmt(now(), 'l, d F Y'))
@section('content')
    <div class="rounded-3xl bg-linear-to-r from-orange-400 to-pink-500 p-6 text-white shadow-xl shadow-orange-200">
        <div class="text-sm font-bold text-orange-100">{{ __('Welcome back') }} 👋</div>
        <div class="mt-1 text-2xl font-black">{{ auth()->user()->displayName() }}</div>
        <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('app.attendance.index') }}" class="rounded-xl bg-white/20 px-4 py-2 text-sm font-extrabold hover:bg-white/30">✅ {{ __('Take attendance') }}</a>
            <a href="{{ route('app.notes.create') }}" class="rounded-xl bg-white/20 px-4 py-2 text-sm font-extrabold hover:bg-white/30">📒 {{ __('Share a note') }}</a>
            <a href="{{ route('app.notices.create') }}" class="rounded-xl bg-white/20 px-4 py-2 text-sm font-extrabold hover:bg-white/30">📢 {{ __('Send notification') }}</a>
            <a href="{{ route('app.messages.new') }}" class="rounded-xl bg-white/20 px-4 py-2 text-sm font-extrabold hover:bg-white/30">💌 {{ __('New message') }}</a>
        </div>
    </div>

    <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat icon="✅" tone="green" :label="__('Present today')" :value="$attToday['taken'] ? n($attToday['percent']).'%' : '—'" :href="route('app.attendance.index')" />
        <x-stat icon="💌" tone="pink" :label="__('Unread messages')" :value="n(auth()->user()->unreadMessages())" :href="route('app.messages')" />
        <x-stat icon="📝" tone="purple" :label="__('Exams')" :value="n($exams->count())" :href="route('app.exams.index')" />
        <x-stat icon="📒" tone="orange" :label="__('My notes')" :value="n($notes->count())" :href="route('app.notes')" />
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
            <div class="flex items-center justify-between"><h2 class="font-black">📒 {{ __('Recent notes') }}</h2><a href="{{ route('app.notes.create') }}" class="text-xs font-extrabold text-brand">+ {{ __('New') }}</a></div>
            <div class="mt-3 divide-y divide-slate-100">
                @forelse ($notes as $n)
                    <a href="{{ route('app.notes.edit', $n) }}" class="block py-3"><div class="font-bold">{{ $n->title }}</div><div class="text-xs text-slate-400">{{ $n->schoolClass->t('name') }} @if ($n->subject)· {{ $n->subject->t('name') }}@endif · {{ dfmt($n->created_at) }}</div></a>
                @empty
                    <p class="py-4 text-center text-sm text-slate-400">{{ __('No notes yet.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
    <div class="card mt-5">
        <h2 class="font-black">📢 {{ __('Latest notices') }}</h2>
        @include('partials.notice-list', ['notices' => $notices])
    </div>
@endsection
