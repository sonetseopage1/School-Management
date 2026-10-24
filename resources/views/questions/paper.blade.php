@extends('layouts.print')
@section('title', $paper->title)
@section('toolbar')
    <a href="{{ route('app.papers.show', [$paper, 'key' => $withKey ? 0 : 1]) }}" class="btn-ghost">{{ $withKey ? '📄 '.__('Question paper') : '🔑 '.__('Answer key') }}</a>
@endsection
@section('content')
    @php $letters = ['a', 'b', 'c', 'd']; $no = 0; @endphp
    <div class="text-center">
        <h1 class="text-xl font-black uppercase">{{ $paper->title }} @if ($withKey)<span class="text-red-600">({{ __('Answer key') }})</span>@endif</h1>
        <div class="text-sm font-bold">{{ $paper->schoolClass->t('name') }} · {{ $paper->subject->t('name') }}</div>
        <div class="mt-1 flex justify-between text-xs"><span>{{ __('Time') }}: {{ n($paper->duration) }} {{ __('min') }}</span><span>{{ __('Full marks') }}: {{ n($paper->total_marks) }}</span></div>
    </div>
    <div class="mt-3 flex justify-between border-y border-slate-300 py-2 text-xs"><span>{{ __('Name') }}: ________________________</span><span>{{ __('Roll') }}: ________</span><span>{{ __('Date') }}: ____________</span></div>
    @if ($paper->instructions)<p class="mt-2 text-xs italic text-slate-600">{{ __('Instructions') }}: {{ $paper->instructions }}</p>@endif

    @foreach (['mcq', 'fill', 'short', 'broad'] as $type)
        @if (isset($groups[$type]))
            <h2 class="mb-2 mt-6 flex justify-between border-b border-slate-300 pb-1 text-sm font-black uppercase"><span>{{ __('type.'.$type) }}</span><span>{{ n($groups[$type]->sum('marks')) }} {{ __('marks') }}</span></h2>
            <ol class="space-y-3 text-sm">
                @foreach ($groups[$type] as $q)
                    @php $no++; @endphp
                    <li class="break-inside-avoid">
                        <div class="flex gap-2"><span class="font-black">{{ n($no) }}.</span><span class="flex-1">{{ $q->text }}</span><span class="text-xs text-slate-500">[{{ n($q->marks) }}]</span></div>
                        @if ($type === 'mcq')
                            <div class="ml-6 mt-1 grid grid-cols-2 gap-x-4">
                                @foreach ($letters as $l)<div class="{{ $withKey && strtolower((string) $q->answer) === $l ? 'font-black text-green-700 underline' : '' }}">({{ $l }}) {{ $q->{'option_'.$l} }}</div>@endforeach
                            </div>
                        @elseif ($type === 'fill' || $withKey)
                            @if ($withKey)<div class="ml-6 mt-1 text-green-700">✔ {{ $q->answer }}</div>@endif
                        @else
                            <div class="ml-6 mt-6"></div>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    @endforeach
    <div class="mt-10 text-center text-xs text-slate-400">— {{ __('End of paper') }} —</div>
@endsection
