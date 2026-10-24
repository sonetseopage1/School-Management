@extends('layouts.public')
@section('title', $notice->t('title'))
@section('content')
    <section class="py-12">
        <article class="mx-auto max-w-3xl px-5">
            <a href="{{ route('public.notices') }}" class="text-sm font-extrabold text-brand">← {{ __('All notices') }}</a>
            <div class="mt-5 rounded-3xl border border-slate-100 bg-white p-6 shadow-soft sm:p-10">
                <span class="rounded-full {{ $notice->is_important ? 'bg-red-50 text-red-500' : 'bg-blue-50 text-brand' }} px-3 py-1 text-xs font-black">{{ $notice->is_important ? __('Important') : __(ucfirst($notice->category)) }}</span>
                <h1 class="mt-4 text-3xl font-black leading-tight">{{ $notice->t('title') }}</h1>
                <div class="mt-2 text-sm text-slate-400">{{ dfmt($notice->published_at, 'l, d F Y') }}</div>
                <div class="mt-6 whitespace-pre-line leading-8 text-slate-600">{{ $notice->t('body') }}</div>
            </div>
        </article>
    </section>
@endsection
