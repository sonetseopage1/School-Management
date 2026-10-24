@extends('layouts.app')
@section('title', __('Invoice'))
@section('content')
    <x-head :back="route('app.fees.index')">
        <form method="POST" action="{{ route('app.fees.destroy', $fee) }}" data-confirm="{{ __('Delete this invoice?') }}">@csrf @method('DELETE')<button class="btn-danger">🗑️</button></form>
    </x-head>
    <div class="grid gap-5 lg:grid-cols-2">
        <div class="card">
            <div class="flex items-center gap-3">
                <img src="{{ $fee->student->photoUrl() }}" class="h-14 w-14 rounded-2xl object-cover" alt="">
                <div><a href="{{ route('app.students.show', $fee->student) }}" class="font-black text-brand">{{ $fee->student->t('name') }}</a><div class="text-xs text-slate-500">{{ $fee->student->classLabel() }} · {{ $fee->student->student_code }}</div></div>
            </div>
            <h2 class="mt-5 text-xl font-black">{{ $fee->title }}</h2>
            <div class="mt-3 space-y-2 text-sm font-bold">
                <div class="flex justify-between"><span class="text-slate-500">{{ __('Amount') }}</span><span>{{ money($fee->amount) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('Paid') }}</span><span class="text-green-600">{{ money($fee->paid) }}</span></div>
                <div class="flex justify-between border-t border-slate-100 pt-2"><span class="text-slate-500">{{ __('Due') }}</span><span class="text-orange-500">{{ money($fee->due()) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('Due date') }}</span><span>{{ dfmt($fee->due_date) }}</span></div>
            </div>
            <h3 class="mt-5 font-black">{{ __('Payments') }}</h3>
            <div class="mt-2 space-y-2">
                @forelse ($fee->payments as $p)
                    <a href="{{ route('app.receipts.show', $p) }}" target="_blank" class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2 text-sm hover:bg-blue-50"><span>🧾 {{ dfmt($p->paid_on) }} · {{ strtoupper($p->method) }}</span><b class="text-green-600">{{ money($p->amount) }}</b></a>
                @empty
                    <p class="text-sm text-slate-400">{{ __('No payments yet.') }}</p>
                @endforelse
            </div>
        </div>
        @if ($fee->due() > 0)
            <form method="POST" action="{{ route('app.fees.pay', $fee) }}" class="card space-y-4 self-start">
                @csrf
                <h2 class="font-black">💵 {{ __('Collect payment') }}</h2>
                <x-field name="amount" type="number" min="1" step="0.01" :max="$fee->due()" :label="__('Amount')" :value="$fee->due()" required />
                <x-field name="method" :label="__('Method')" :options="['cash' => __('Cash'), 'bkash' => 'bKash', 'nagad' => 'Nagad', 'bank' => __('Bank')]" />
                <x-field name="paid_on" type="date" :label="__('Date')" :value="today()->toDateString()" :max="today()->toDateString()" required />
                <x-field name="note" :label="__('Note')" />
                <button class="btn-primary w-full">✅ {{ __('Record payment') }}</button>
            </form>
        @else
            <div class="card self-start bg-green-50 text-center"><div class="text-5xl">🎉</div><div class="mt-2 font-black text-green-700">{{ __('Fully paid') }}</div></div>
        @endif
    </div>
@endsection
