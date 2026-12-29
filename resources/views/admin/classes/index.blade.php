@extends('layouts.app')
@section('title', __('Classes'))
@section('content')
    <x-head :title="__('Classes & Sections')">
        <button type="button" data-toggle="#newClass" class="btn-primary">➕ {{ __('New class') }}</button>
    </x-head>

    <form id="newClass" method="POST" action="{{ route('app.classes.store') }}" class="card {{ $errors->any() ? '' : 'hidden' }} mb-5 grid gap-3 sm:grid-cols-5">
        @csrf
        @if (\App\Support\BranchContext::mustChoose())
            <div class="sm:col-span-5">@include('partials.branch-field', ['branches' => \App\Support\BranchContext::choices()])</div>
        @endif
        <x-field name="name" :label="__('Class name')" placeholder="Class Six" required />
        <x-field name="name_bn" :label="__('Name (Bangla)')" placeholder="ষষ্ঠ শ্রেণি" />
        <x-field name="level" type="number" min="0" :label="__('Order (level)')" value="1" required :hint="__('Used for ordering and promotion')" />
        <x-field name="group" :label="__('Group')" :blank="__('— None —')" :options="['science' => __('Science'), 'business' => __('Business Studies'), 'humanities' => __('Humanities')]" />
        <div class="self-end"><button class="btn-primary w-full">{{ __('Create') }}</button></div>
    </form>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($classes as $c)
            <a href="{{ route('app.classes.show', $c) }}" class="card transition hover:-translate-y-0.5">
                <div class="flex items-center justify-between">
                    <div class="text-lg font-black">{{ $c->t('name') }}</div>
                    <span class="badge bg-blue-50 text-brand">#{{ n($c->level) }}</span>
                </div>
                <div class="mt-4 grid grid-cols-3 gap-2 text-center text-xs font-bold">
                    <div class="rounded-xl bg-green-50 py-2 text-green-700"><div class="text-lg font-black">{{ n($c->students_count) }}</div>{{ __('Students') }}</div>
                    <div class="rounded-xl bg-orange-50 py-2 text-orange-600"><div class="text-lg font-black">{{ n($c->sections_count) }}</div>{{ __('Sections') }}</div>
                    <div class="rounded-xl bg-purple-50 py-2 text-purple-600"><div class="text-lg font-black">{{ n($c->subjects_count) }}</div>{{ __('Subjects') }}</div>
                </div>
            </a>
        @empty
            <div class="col-span-full"><x-empty icon="🏫" :text="__('No classes yet. Create the first one!')" /></div>
        @endforelse
    </div>
@endsection
