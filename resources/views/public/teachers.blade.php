@extends('layouts.public')
@section('title', __('Our Teachers'))
@section('content')
    <section class="bg-cream py-14">
        <div class="mx-auto max-w-7xl px-5 text-center lg:px-8">
            <div class="text-xs font-black uppercase tracking-[.25em] text-coral">{{ __('Meet our team') }}</div>
            <h1 class="mt-3 text-4xl font-black">{{ __('Teachers who inspire') }}</h1>
            <p class="mx-auto mt-3 max-w-xl text-slate-500">{{ __('Kind hearts, brilliant minds and a passion for teaching.') }}</p>
        </div>
    </section>
    <section class="py-14">
        @if ($branches->count() > 1)
            <div class="mx-auto mb-8 flex max-w-7xl flex-wrap justify-center gap-2 px-5 lg:px-8">
                <a href="{{ route('teachers') }}" class="rounded-full px-4 py-2 text-sm font-extrabold {{ $branch ? 'bg-white text-slate-500 shadow-sm' : 'bg-brand text-white shadow-md' }}">{{ __('All branches') }}</a>
                @foreach ($branches as $b)
                    <a href="{{ route('teachers', ['branch' => $b->id]) }}" class="rounded-full px-4 py-2 text-sm font-extrabold {{ $branch?->id === $b->id ? 'bg-brand text-white shadow-md' : 'bg-white text-slate-500 shadow-sm' }}">{{ $b->t('name') }}</a>
                @endforeach
            </div>
        @endif
        <div class="mx-auto grid max-w-7xl grid-cols-2 gap-4 px-5 sm:gap-6 lg:grid-cols-4 lg:px-8">
            @forelse ($teachers as $p)
                @include('public.partials.teacher-card', ['p' => $p, 'full' => true])
            @empty
                <p class="col-span-full text-center text-slate-500">{{ __('No teachers listed yet.') }}</p>
            @endforelse
        </div>
    </section>
@endsection
