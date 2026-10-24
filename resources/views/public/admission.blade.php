@extends('layouts.public')
@section('title', __('Admission'))
@section('content')
    <section class="py-14">
        <div class="mx-auto grid max-w-6xl gap-10 px-5 lg:grid-cols-2 lg:px-8">
            <div>
                <div class="text-5xl">🎒 🌟 🎈</div>
                <h1 class="mt-5 text-4xl font-black leading-tight">{{ __('Give your little star a bright beginning!') }}</h1>
                <p class="mt-4 leading-7 text-slate-500">{{ __('Join a community where children feel safe, valued and excited to learn every day.') }}</p>
                <ol class="mt-8 space-y-4">
                    @foreach (['Send the enquiry form', 'Our office will call you', 'Visit the campus & submit documents', 'Welcome to the family!'] as $i => $step)
                        <li class="flex items-center gap-4"><span class="flex h-10 w-10 items-center justify-center rounded-full bg-brand font-black text-white">{{ n($i + 1) }}</span><span class="font-bold">{{ __($step) }}</span></li>
                    @endforeach
                </ol>
            </div>
            @include('public.partials.contact-form', ['type' => 'admission'])
        </div>
    </section>
@endsection
