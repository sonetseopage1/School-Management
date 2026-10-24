@extends('layouts.public')
@section('title', __('FAQ'))
@section('content')
    <section class="bg-[#F4F7FF] py-14">
        <div class="mx-auto max-w-7xl px-5 text-center lg:px-8">
            <div class="text-xs font-black uppercase tracking-[.25em] text-brand">{{ __('Got questions?') }}</div>
            <h1 class="mt-3 text-4xl font-black">{{ __('Frequently asked questions') }}</h1>
        </div>
    </section>
    <section class="py-12">
        <div class="mx-auto max-w-3xl space-y-3 px-5">
            @include('public.partials.faq-list', ['faqs' => $faqs])
        </div>
    </section>
@endsection
