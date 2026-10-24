@extends('layouts.public')
@section('title', __('Notices'))
@section('content')
    <section class="bg-[#F4F7FF] py-14">
        <div class="mx-auto max-w-7xl px-5 text-center lg:px-8">
            <div class="text-xs font-black uppercase tracking-[.25em] text-coral">{{ __('Stay in the loop') }}</div>
            <h1 class="mt-3 text-4xl font-black">{{ __('Latest Notices & Updates') }}</h1>
        </div>
    </section>
    <section class="py-12">
        <div class="mx-auto max-w-4xl space-y-4 px-5">
            @forelse ($notices as $notice)
                <a href="{{ route('public.notice', $notice) }}" class="flex gap-4 rounded-3xl border border-slate-100 bg-white p-5 shadow-soft transition hover:-translate-y-0.5">
                    <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-2xl {{ $notice->is_important ? 'bg-red-50 text-red-500' : 'bg-blue-50 text-brand' }}">
                        <span class="text-xl font-black">{{ n($notice->published_at->format('d')) }}</span>
                        <span class="text-[9px] font-black uppercase">{{ dfmt($notice->published_at, 'M') }}</span>
                    </div>
                    <div class="min-w-0">
                        <span class="rounded-full bg-slate-100 px-2 py-1 text-[10px] font-black text-slate-500">{{ $notice->is_important ? __('Important') : __(ucfirst($notice->category)) }}</span>
                        <h2 class="mt-2 font-black">{{ $notice->t('title') }}</h2>
                        <p class="mt-1 text-sm leading-6 text-slate-500">{{ \Illuminate\Support\Str::limit(strip_tags($notice->t('body')), 160) }}</p>
                    </div>
                </a>
            @empty
                <p class="text-center text-slate-500">{{ __('No public notices right now.') }}</p>
            @endforelse
            <div>{{ $notices->links() }}</div>
        </div>
    </section>
@endsection
