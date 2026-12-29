@extends('layouts.app')
@section('title', __('Dashboard'))
@section('subtitle', dfmt(now(), 'l, d F Y'))
@section('hero', '1')
@section('content')
    <x-hero docked :title="auth()->user()->displayName()">
        <a href="{{ route('app.fees.create') }}" class="hero-pill"><x-icon name="🧾" class="text-base max-[375px]:hidden" /> <span>{{ __('Create invoices') }}</span></a>
        <a href="{{ route('app.fees.index') }}" class="hero-pill"><x-icon name="💰" class="text-base max-[375px]:hidden" /> <span>{{ __('Collect fees') }}</span></a>
        <a href="{{ route('app.attendance.index') }}" class="hero-pill"><x-icon name="✅" class="text-base max-[375px]:hidden" /> <span>{{ __('Take attendance') }}</span></a>
    </x-hero>
    <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat icon="💵" tone="green" :label="__('Collected this month')" :value="money($month['collected'])" />
        <x-stat icon="🧾" tone="red" :label="__('Expenses this month')" :value="money($month['expense'])" :href="route('app.expenses.index')" />
        <x-stat icon="⚖️" tone="blue" :label="__('Balance')" :value="money($month['collected'] - $month['expense'])" />
        <x-stat icon="⏳" tone="orange" :label="__('Total due')" :value="money($month['due'])" :href="route('app.fees.index', ['status' => 'unpaid'])" />
    </div>
    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <div class="card">
            <h2 class="font-black">🧾 {{ __('Recent payments') }}</h2>
            <div class="mt-3 divide-y divide-slate-100">
                @forelse ($recent as $p)
                    <a href="{{ route('app.receipts.show', $p) }}" class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0"><div class="truncate font-bold">{{ $p->fee->student->t('name') ?? $p->fee->student->name }}</div><div class="text-xs text-slate-400">{{ $p->fee->title }} · {{ dfmt($p->paid_on) }}</div></div>
                        <div class="font-black text-green-600">{{ money($p->amount) }}</div>
                    </a>
                @empty
                    <p class="py-4 text-center text-sm text-slate-400">{{ __('No payments yet.') }}</p>
                @endforelse
            </div>
        </div>
        <div class="card">
            <h2 class="font-black">⏰ {{ __('Overdue fees') }}</h2>
            <div class="mt-3 divide-y divide-slate-100">
                @forelse ($overdue as $f)
                    <a href="{{ route('app.fees.show', $f) }}" class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0"><div class="truncate font-bold">{{ $f->student->t('name') ?? $f->student->name }}</div><div class="text-xs text-red-400">{{ $f->title }} · {{ __('due') }} {{ dfmt($f->due_date) }}</div></div>
                        <div class="font-black text-orange-500">{{ money($f->due()) }}</div>
                    </a>
                @empty
                    <p class="py-4 text-center text-sm text-slate-400">🎉 {{ __('No overdue fees.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
    <div class="card mt-5">
        <h2 class="font-black">📢 {{ __('Latest notices') }}</h2>
        @include('partials.notice-list', ['notices' => $notices])
    </div>
@endsection
