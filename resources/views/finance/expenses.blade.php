@extends('layouts.app')
@section('title', __('Expenses'))
@section('content')
    <x-head :title="__('Expenses')" :back="route('app.fees.index')" />
    <form method="GET" class="mb-4"><input type="month" name="month" value="{{ $month }}" class="input !w-auto" onchange="this.form.submit()"></form>
    <div class="mb-4 grid grid-cols-3 gap-3">
        <x-stat icon="💵" tone="green" :label="__('Income')" :value="money($income)" />
        <x-stat icon="🧾" tone="red" :label="__('Expenses')" :value="money($expenses->sum('amount'))" />
        <x-stat icon="⚖️" tone="blue" :label="__('Balance')" :value="money($income - $expenses->sum('amount'))" />
    </div>
    <div class="grid gap-5 lg:grid-cols-3">
        <form method="POST" action="{{ route('app.expenses.store') }}" class="card space-y-3 self-start">
            @csrf
            <h2 class="font-black">➕ {{ __('Add expense') }}</h2>
            @if (\App\Support\BranchContext::mustChoose())
                @include('partials.branch-field', ['branches' => \App\Support\BranchContext::choices()])
            @endif
            <x-field name="title" :label="__('Title')" required />
            <x-field name="category" :label="__('Category')" :options="collect(['salary', 'utilities', 'maintenance', 'supplies', 'events', 'general'])->mapWithKeys(fn ($c) => [$c => __(ucfirst($c))])->all()" />
            <div class="grid grid-cols-2 gap-3">
                <x-field name="amount" type="number" min="1" step="0.01" :label="__('Amount')" required />
                <x-field name="spent_on" type="date" :label="__('Date')" :value="today()->toDateString()" required />
            </div>
            <x-field name="note" :label="__('Note')" />
            <button class="btn-primary w-full">{{ __('Save') }}</button>
        </form>
        <div class="card lg:col-span-2">
            <div class="divide-y divide-slate-100">
                @forelse ($expenses as $e)
                    <div class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0"><div class="truncate font-bold">{{ $e->title }}</div><div class="text-xs text-slate-400">{{ __(ucfirst($e->category)) }} · {{ dfmt($e->spent_on) }} @if ($e->note)· {{ $e->note }}@endif</div></div>
                        <div class="flex items-center gap-3"><b class="text-red-500">{{ money($e->amount) }}</b><form method="POST" action="{{ route('app.expenses.destroy', $e) }}" data-confirm="{{ __('Delete?') }}">@csrf @method('DELETE')<button class="text-red-300">🗑️</button></form></div>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-slate-400">{{ __('No expenses this month.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
