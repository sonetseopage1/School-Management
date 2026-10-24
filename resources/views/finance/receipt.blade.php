@extends('layouts.print')
@section('title', __('Receipt'))
@section('content')
    @php $f = $payment->fee; $s = $f->student; @endphp
    <div class="mx-auto max-w-md">
        <h1 class="text-center text-xl font-black uppercase">{{ __('Payment receipt') }}</h1>
        <div class="mt-1 text-center text-xs text-slate-500">#{{ str_pad($payment->id, 6, '0', STR_PAD_LEFT) }} · {{ dfmt($payment->paid_on, 'd M Y') }}</div>
        <div class="mt-5 space-y-2 text-sm">
            <div class="flex justify-between"><span class="text-slate-500">{{ __('Student') }}</span><b>{{ $s->t('name') }}</b></div>
            <div class="flex justify-between"><span class="text-slate-500">ID</span><b>{{ $s->student_code }}</b></div>
            <div class="flex justify-between"><span class="text-slate-500">{{ __('Class') }}</span><b>{{ $s->classLabel() }}</b></div>
            <div class="flex justify-between"><span class="text-slate-500">{{ __('For') }}</span><b>{{ $f->title }}</b></div>
            <div class="flex justify-between"><span class="text-slate-500">{{ __('Method') }}</span><b>{{ strtoupper($payment->method) }}</b></div>
            <div class="flex justify-between border-t-2 border-ink pt-3 text-lg"><span class="font-black">{{ __('Amount paid') }}</span><b>{{ money($payment->amount) }}</b></div>
            <div class="flex justify-between text-xs text-slate-500"><span>{{ __('Remaining due') }}</span><span>{{ money($f->due()) }}</span></div>
        </div>
        <div class="mt-14 flex justify-between text-xs"><div class="border-t border-slate-400 px-4 pt-1">{{ __('Guardian') }}</div><div class="border-t border-slate-400 px-4 pt-1">{{ $payment->receiver?->displayName() ?? __('Accounts') }}</div></div>
    </div>
@endsection
