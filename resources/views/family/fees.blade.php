@extends('layouts.app')
@section('title', __('Fees'))
@section('content')
    @include('partials.child-switch')
    @if (! $student)
        <x-empty icon="🎒" :text="__('No student is linked to this account yet.')" />
    @else
        <div class="grid grid-cols-2 gap-3 sm:max-w-md">
            <x-stat icon="💰" tone="blue" :label="__('Billed')" :value="money($fees->sum('amount'))" />
            <x-stat icon="⏳" tone="orange" :label="__('Due')" :value="money($fees->sum(fn ($f) => $f->due()))" />
        </div>
        <div class="mt-5 space-y-3">
            @forelse ($fees as $f)
                <div class="card !p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div><div class="font-black">{{ $f->title }}</div><div class="text-xs text-slate-400">{{ __('Due date') }}: {{ dfmt($f->due_date) }}</div></div>
                        <div class="text-right"><div class="font-black">{{ money($f->amount) }}</div><span class="badge {{ ['paid' => 'bg-green-50 text-green-600', 'partial' => 'bg-yellow-50 text-yellow-700', 'unpaid' => 'bg-red-50 text-red-500'][$f->status] }}">{{ __(ucfirst($f->status)) }}</span></div>
                    </div>
                    @foreach ($f->payments as $p)<div class="mt-2 rounded-xl bg-slate-50 px-3 py-1.5 text-xs text-slate-500">✔ {{ money($p->amount) }} · {{ dfmt($p->paid_on) }} · {{ strtoupper($p->method) }}</div>@endforeach
                </div>
            @empty
                <x-empty icon="💰" :text="__('No fees.')" />
            @endforelse
        </div>
    @endif
@endsection
