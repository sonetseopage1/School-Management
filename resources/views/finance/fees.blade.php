@extends('layouts.app')
@section('title', __('Fees'))
@section('content')
    <x-head :title="__('Fees & invoices')">
        <a href="{{ route('app.expenses.index') }}" class="btn-ghost">🧾 {{ __('Expenses') }}</a>
        <a href="{{ route('app.fees.create') }}" class="btn-primary">➕ {{ __('Create invoices') }}</a>
    </x-head>
    <div class="mb-4 grid grid-cols-3 gap-3">
        <x-stat icon="🧮" tone="blue" :label="__('Billed')" :value="money($totals['billed'])" />
        <x-stat icon="💵" tone="green" :label="__('Collected')" :value="money($totals['paid'])" />
        <x-stat icon="⏳" tone="orange" :label="__('Due')" :value="money($totals['billed'] - $totals['paid'])" />
    </div>
    <form method="GET" class="card mb-4 grid gap-3 !p-4 sm:grid-cols-4">
        <select name="status" class="input" onchange="this.form.submit()"><option value="">{{ __('All statuses') }}</option>@foreach (['unpaid', 'partial', 'paid'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ __(ucfirst($s)) }}</option>@endforeach</select>
        <select name="class" class="input" onchange="this.form.submit()"><option value="">{{ __('All classes') }}</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected(request('class') == $c->id)>{{ $c->t('name') }}</option>@endforeach</select>
        <input name="q" value="{{ request('q') }}" class="input sm:col-span-2" placeholder="🔍 {{ __('Search student name or ID') }}">
    </form>
    <div class="space-y-2">
        @forelse ($fees as $f)
            <a href="{{ route('app.fees.show', $f) }}" class="card flex items-center gap-3 !p-4 transition hover:-translate-y-0.5">
                <img src="{{ $f->student->photoUrl() }}" class="h-11 w-11 shrink-0 rounded-xl object-cover" alt="">
                <div class="min-w-0 flex-1"><div class="truncate font-black">{{ $f->student->t('name') }}</div><div class="truncate text-xs text-slate-500">{{ $f->title }} · {{ $f->student->classLabel() }}</div></div>
                <div class="text-right"><div class="font-black">{{ money($f->amount) }}</div><span class="badge {{ ['paid' => 'bg-green-50 text-green-600', 'partial' => 'bg-yellow-50 text-yellow-700', 'unpaid' => 'bg-red-50 text-red-500'][$f->status] }}">{{ __(ucfirst($f->status)) }}</span></div>
            </a>
        @empty
            <x-empty icon="💰" :text="__('No invoices found.')" />
        @endforelse
    </div>
    <div class="mt-5">{{ $fees->links() }}</div>
@endsection
