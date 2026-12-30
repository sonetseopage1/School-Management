@extends('layouts.app')
@php $editing = $student->exists; @endphp
@section('title', $editing ? __('Edit student') : __('Add student'))
@section('content')
    <x-head :title="$editing ? $student->name : __('Add student')" :back="route('app.students.index')" />

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('app.students.update', $student) : route('app.students.store') }}" class="grid max-w-4xl gap-5">
        @csrf @if ($editing) @method('PUT') @endif

        <div class="card space-y-4">
            <h2 class="font-black">🎓 {{ __('Student information') }}</h2>
            <div class="flex items-center gap-4">
                <img data-crop-target src="{{ $student->photoUrl() }}" class="h-20 w-20 rounded-3xl object-cover" alt="">
                <x-field name="photo" type="file" :label="__('Photo')" accept="image/*" data-crop class="flex-1" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="name" :label="__('Name')" :value="$student->name" required />
                <x-field name="name_bn" :label="__('Name (Bangla)')" :value="$student->name_bn" />
                <x-class-section :classes="$classes" :class-id="$student->school_class_id" :section-id="$student->section_id" class-key="school_class_id" section-key="section_id" :required="true" :section-blank="__('No section')" class="sm:col-span-2" />
                <x-field name="roll" type="number" min="1" :label="__('Roll')" :value="$student->roll" />
                <x-field name="gender" :label="__('Gender')" :options="['male' => __('Male'), 'female' => __('Female'), 'other' => __('Other')]" :value="$student->gender" />
                <x-field name="dob" type="date" :label="__('Date of birth')" :value="$student->dob?->format('Y-m-d')" />
                <x-field name="blood_group" :label="__('Blood group')" :value="$student->blood_group" placeholder="O+" />
                <x-field name="admission_date" type="date" :label="__('Admission date')" :value="$student->admission_date?->format('Y-m-d')" />
                <x-field name="status" :label="__('Status')" :options="['active' => __('Active'), 'passed' => __('Passed'), 'left' => __('Left')]" :value="$student->status" />
                <x-field name="address" :label="__('Address')" :value="$student->address" class="sm:col-span-2" />
            </div>
        </div>

        <div class="card space-y-4">
            <h2 class="font-black">👨‍👩‍👧 {{ __('Guardian') }}</h2>
            <x-field name="guardian_id" :label="__('Existing guardian')" :blank="__('— Select —')" :value="$student->guardian_id"
                     :options="$guardians->mapWithKeys(fn ($g) => [$g->id => $g->name.' ('.($g->phone ?: '—').')'])->all()" />
            <details class="rounded-2xl bg-slate-50 p-4" @if (old('new_guardian_name')) open @endif>
                <summary class="cursor-pointer text-sm font-extrabold text-brand">➕ {{ __('Or create a new guardian account') }}</summary>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-field name="new_guardian_name" :label="__('Guardian name')" />
                    <x-field name="new_guardian_phone" :label="__('Guardian phone (login)')" />
                    <x-field name="new_guardian_email" type="email" :label="__('Email (optional)')" />
                    <x-field name="new_guardian_password" type="password" :label="__('Password')" :hint="__('Default: 123456')" />
                </div>
            </details>
        </div>

        @unless ($student->user_id)
            <div class="card space-y-4">
                <label class="flex items-center gap-2 font-black"><input type="checkbox" name="create_login" value="1" class="h-5 w-5 rounded" onchange="document.getElementById('loginBox').classList.toggle('hidden', !this.checked)" @checked(old('create_login'))> 🔐 {{ __('Create a student login') }}</label>
                <div id="loginBox" class="{{ old('create_login') ? '' : 'hidden' }} grid gap-4 sm:grid-cols-3">
                    <x-field name="login_email" type="email" :label="__('Email')" />
                    <x-field name="login_phone" :label="__('Phone')" />
                    <x-field name="login_password" type="password" :label="__('Password')" :hint="__('Default: 123456')" />
                </div>
            </div>
        @endunless
        @if ($student->user_id)
            <div class="card space-y-4">
                <x-field name="student_phone" :label="__('Student phone (login)')" :value="$student->user?->phone" :hint="__('Result SMS goes to this number.')" />
            </div>
        @endif

        <div class="flex gap-2">
            <button class="btn-primary">💾 {{ __('Save') }}</button>
            @if ($editing)
                <button form="delStudent" class="btn-danger">🗑️ {{ __('Delete') }}</button>
            @endif
            <a href="{{ route('app.students.index') }}" class="btn-ghost">{{ __('Cancel') }}</a>
        </div>
    </form>
    @if ($editing)
        <form id="delStudent" method="POST" action="{{ route('app.students.destroy', $student) }}" data-confirm="{{ __('Delete this student and all records?') }}">@csrf @method('DELETE')</form>
    @endif
@endsection
