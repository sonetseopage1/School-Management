@extends('layouts.app')
@section('title', $class->t('name'))
@section('content')
    <x-head :title="$class->t('name')" :back="route('app.classes.index')">
        <form method="POST" action="{{ route('app.classes.destroy', $class) }}" data-confirm="{{ __('Delete this class with its sections and subjects?') }}">@csrf @method('DELETE')<button class="btn-danger">🗑️ {{ __('Delete class') }}</button></form>
    </x-head>

    <form method="POST" action="{{ route('app.classes.update', $class) }}" class="card mb-5 grid gap-3 sm:grid-cols-5">
        @csrf @method('PUT')
        <x-field name="name" :label="__('Class name')" :value="$class->name" required />
        <x-field name="name_bn" :label="__('Name (Bangla)')" :value="$class->name_bn" />
        <x-field name="level" type="number" min="0" :label="__('Order (level)')" :value="$class->level" required />
        <x-field name="group" :label="__('Group')" :blank="__('— None —')" :value="$class->group" :options="['science' => __('Science'), 'business' => __('Business Studies'), 'humanities' => __('Humanities')]" />
        <div class="self-end"><button class="btn-primary w-full">💾 {{ __('Save') }}</button></div>
    </form>

    {{-- Sections --}}
    <div class="card mb-5">
        <h2 class="font-black">🏷️ {{ __('Sections') }}</h2>
        <div class="mt-3 space-y-2">
            @foreach ($class->sections as $s)
                <details class="rounded-2xl bg-slate-50 p-3">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                        <div><span class="font-black">{{ __('Section') }} {{ $s->name }}</span> <span class="text-xs text-slate-500">· {{ n($s->students_count) }}/{{ n($s->capacity) }} · {{ $s->classTeacher?->displayName() ?? __('No class teacher') }}</span></div>
                        <span class="text-xs font-extrabold text-brand">✏️ {{ __('Edit') }}</span>
                    </summary>
                    <form method="POST" action="{{ route('app.sections.update', $s) }}" class="mt-3 grid gap-3 sm:grid-cols-4">
                        @csrf @method('PUT')
                        <x-field name="name" :label="__('Section name')" :value="$s->name" required :id="'sn'.$s->id" />
                        <x-field name="capacity" type="number" min="1" :label="__('Capacity')" :value="$s->capacity" required :id="'sc'.$s->id" />
                        <x-field name="class_teacher_id" :label="__('Class teacher')" :blank="__('— None —')" :value="$s->class_teacher_id" :options="$teachers->pluck('name', 'id')->all()" :id="'st'.$s->id" />
                        <div class="flex items-end gap-2"><button class="btn-primary flex-1">{{ __('Save') }}</button><button form="delSec{{ $s->id }}" class="btn-danger">🗑️</button></div>
                    </form>
                    <form id="delSec{{ $s->id }}" method="POST" action="{{ route('app.sections.destroy', $s) }}" data-confirm="{{ __('Delete this section?') }}">@csrf @method('DELETE')</form>
                </details>
            @endforeach
        </div>
        <form method="POST" action="{{ route('app.sections.store', $class) }}" class="mt-4 grid gap-3 rounded-2xl border-2 border-dashed border-slate-200 p-3 sm:grid-cols-4">
            @csrf
            <x-field name="name" :label="__('New section')" placeholder="A" required id="newSecName" />
            <x-field name="capacity" type="number" min="1" :label="__('Capacity')" value="40" required id="newSecCap" />
            <x-field name="class_teacher_id" :label="__('Class teacher')" :blank="__('— None —')" :options="$teachers->pluck('name', 'id')->all()" id="newSecTeacher" />
            <div class="self-end"><button class="btn-soft w-full">➕ {{ __('Add section') }}</button></div>
        </form>
    </div>

    {{-- Subjects --}}
    <div class="card">
        <h2 class="font-black">📚 {{ __('Subjects') }}</h2>
        <div class="mt-3 space-y-2">
            @foreach ($class->subjects as $sub)
                <details class="rounded-2xl bg-slate-50 p-3">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                        <div><span class="font-black">{{ $sub->t('name') }}</span> <span class="text-xs text-slate-500">· {{ __('Full') }} {{ n($sub->full_marks) }} · {{ __('Pass') }} {{ n($sub->pass_marks) }}</span></div>
                        <span class="text-xs font-extrabold text-brand">✏️ {{ __('Edit') }}</span>
                    </summary>
                    <form method="POST" action="{{ route('app.subjects.update', $sub) }}" class="mt-3 grid gap-3 sm:grid-cols-6">
                        @csrf @method('PUT')
                        <x-field name="name" :label="__('Name')" :value="$sub->name" required class="sm:col-span-2" :id="'sbn'.$sub->id" />
                        <x-field name="name_bn" :label="__('Name (Bangla)')" :value="$sub->name_bn" class="sm:col-span-2" :id="'sbb'.$sub->id" />
                        <x-field name="code" :label="__('Code')" :value="$sub->code" :id="'sbc'.$sub->id" />
                        <div></div>
                        <x-field name="full_marks" type="number" :label="__('Full marks')" :value="$sub->full_marks" required :id="'sbf'.$sub->id" />
                        <x-field name="pass_marks" type="number" :label="__('Pass marks')" :value="$sub->pass_marks" required :id="'sbp'.$sub->id" />
                        <div class="flex items-end gap-2 sm:col-span-2"><button class="btn-primary flex-1">{{ __('Save') }}</button><button form="delSub{{ $sub->id }}" class="btn-danger">🗑️</button></div>
                    </form>
                    <form id="delSub{{ $sub->id }}" method="POST" action="{{ route('app.subjects.destroy', $sub) }}" data-confirm="{{ __('Delete this subject?') }}">@csrf @method('DELETE')</form>
                </details>
            @endforeach
        </div>
        <form method="POST" action="{{ route('app.subjects.store', $class) }}" class="mt-4 grid gap-3 rounded-2xl border-2 border-dashed border-slate-200 p-3 sm:grid-cols-6">
            @csrf
            <x-field name="name" :label="__('New subject')" placeholder="Mathematics" required class="sm:col-span-2" id="newSubName" />
            <x-field name="name_bn" :label="__('Name (Bangla)')" placeholder="গণিত" class="sm:col-span-2" id="newSubBn" />
            <x-field name="code" :label="__('Code')" id="newSubCode" />
            <div></div>
            <x-field name="full_marks" type="number" :label="__('Full marks')" value="100" required id="newSubFull" />
            <x-field name="pass_marks" type="number" :label="__('Pass marks')" value="33" required id="newSubPass" />
            <div class="self-end sm:col-span-2"><button class="btn-soft w-full">➕ {{ __('Add subject') }}</button></div>
        </form>
    </div>
@endsection
