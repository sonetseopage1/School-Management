@extends('layouts.app')
@php $editing = $exam->exists; @endphp
@section('title', $editing ? __('Edit exam') : __('New exam'))
@section('content')
    <x-head :title="$editing ? __('Edit exam') : __('New exam')" :back="$editing ? route('app.exams.show', $exam) : route('app.exams.index')" />
    <form method="POST" action="{{ $editing ? route('app.exams.update', $exam) : route('app.exams.store') }}" class="card grid max-w-3xl gap-4 sm:grid-cols-2">
        @csrf @if ($editing) @method('PUT') @endif
        <x-field name="school_class_id" :label="__('Class')" :options="$classes->mapWithKeys(fn ($c) => [$c->id => $c->t('name')])->all()" :blank="__('Select class')" :value="$exam->school_class_id" required />
        <x-field name="academic_year" :label="__('Academic year')" :value="$exam->academic_year" />
        <x-field name="name" :label="__('Exam name')" :value="$exam->name" placeholder="Half Yearly Exam" required />
        <x-field name="name_bn" :label="__('Exam name (Bangla)')" :value="$exam->name_bn" placeholder="অর্ধবার্ষিক পরীক্ষা" />
        <x-field name="start_date" type="date" :label="__('Start date')" :value="$exam->start_date?->format('Y-m-d')" />
        <x-field name="end_date" type="date" :label="__('End date')" :value="$exam->end_date?->format('Y-m-d')" />
        <div class="flex gap-2 sm:col-span-2"><button class="btn-primary">💾 {{ __('Save') }}</button><a href="{{ route('app.exams.index') }}" class="btn-ghost">{{ __('Cancel') }}</a></div>
    </form>
@endsection
