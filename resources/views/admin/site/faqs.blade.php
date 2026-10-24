@extends('layouts.app')
@section('title', __('FAQ'))
@section('content')
    <x-head :title="__('Frequently asked questions')" />

    <div class="space-y-2">
        @foreach ($faqs as $f)
            <details class="card !p-4">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-bold">
                    <span class="min-w-0 truncate">{{ $f->question }}</span>
                    <span class="flex items-center gap-2">@unless ($f->is_active)<span class="badge bg-slate-100 text-slate-500">{{ __('Hidden') }}</span>@endunless<span class="text-xs font-extrabold text-brand">✏️</span></span>
                </summary>
                <form method="POST" action="{{ route('app.site.faqs.update', $f) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf @method('PUT')
                    <x-field name="question" :label="__('Question')" :value="$f->question" required :id="'q'.$f->id" />
                    <x-field name="question_bn" :label="__('Question (Bangla)')" :value="$f->question_bn" :id="'qb'.$f->id" />
                    <x-field name="answer" type="textarea" :label="__('Answer')" :value="$f->answer" required :id="'a'.$f->id" />
                    <x-field name="answer_bn" type="textarea" :label="__('Answer (Bangla)')" :value="$f->answer_bn" :id="'ab'.$f->id" />
                    <x-field name="sort_order" type="number" :label="__('Order')" :value="$f->sort_order" :id="'o'.$f->id" />
                    <label class="flex items-center gap-2 self-end pb-3 text-sm font-bold"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="h-5 w-5 rounded" @checked($f->is_active)> {{ __('Visible') }}</label>
                    <div class="flex gap-2 sm:col-span-2"><button class="btn-primary">{{ __('Save') }}</button><button form="delFaq{{ $f->id }}" class="btn-danger">🗑️</button></div>
                </form>
                <form id="delFaq{{ $f->id }}" method="POST" action="{{ route('app.site.faqs.destroy', $f) }}" data-confirm="{{ __('Delete?') }}">@csrf @method('DELETE')</form>
            </details>
        @endforeach
    </div>

    <form method="POST" action="{{ route('app.site.faqs.store') }}" class="card mt-5 grid gap-3 sm:grid-cols-2">
        @csrf
        <h2 class="font-black sm:col-span-2">➕ {{ __('Add a question') }}</h2>
        <x-field name="question" :label="__('Question')" required id="nq" />
        <x-field name="question_bn" :label="__('Question (Bangla)')" id="nqb" />
        <x-field name="answer" type="textarea" :label="__('Answer')" required id="na" />
        <x-field name="answer_bn" type="textarea" :label="__('Answer (Bangla)')" id="nab" />
        <x-field name="sort_order" type="number" :label="__('Order')" value="0" id="no" />
        <div class="self-end"><button class="btn-primary">{{ __('Add') }}</button></div>
    </form>
@endsection
