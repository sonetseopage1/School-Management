@extends('layouts.app')
@php $editing = $notice->exists; $me = auth()->user(); $isTeacher = $me->hasRole('teacher'); @endphp
@section('title', $editing ? __('Edit notice') : ($isTeacher ? __('Send notification') : __('New notice')))
@section('content')
    <x-head :title="$editing ? __('Edit notice') : ($isTeacher ? __('Send notification') : __('New notice'))" :back="route('app.notices')" />
    <form method="POST" action="{{ $editing ? route('app.notices.update', $notice) : route('app.notices.store') }}" class="card grid max-w-3xl gap-4 sm:grid-cols-2">
        @csrf @if ($editing) @method('PUT') @endif
        <x-field name="title" :label="__('Title')" :value="$notice->title" required class="sm:col-span-2" />
        <x-field name="title_bn" :label="__('Title (Bangla)')" :value="$notice->title_bn" class="sm:col-span-2" />
        <x-field name="body" type="textarea" rows="5" :label="__('Details')" :value="$notice->body" class="sm:col-span-2" />
        <x-field name="body_bn" type="textarea" rows="5" :label="__('Details (Bangla)')" :value="$notice->body_bn" class="sm:col-span-2" />
        <x-field name="category" :label="__('Category')" :options="collect(\App\Models\Notice::CATEGORIES)->mapWithKeys(fn ($c) => [$c => __(ucfirst($c))])->all()" :value="$notice->category" />
        <x-field name="audience" id="aud" :label="__('Send to')" :value="$notice->audience"
                 :options="$isTeacher ? ['class' => __('A class (students & guardians)'), 'guardians' => __('All guardians')] : ['all' => __('Everyone'), 'teachers' => __('Teachers'), 'guardians' => __('Guardians'), 'class' => __('A specific class')]" />
        <div id="classBox"><x-field name="school_class_id" :label="__('Class')" :blank="__('Select class')" :options="$classes->mapWithKeys(fn ($c) => [$c->id => $c->t('name')])->all()" :value="$notice->school_class_id" /></div>
        <x-field name="published_at" type="datetime-local" :label="__('Publish at')" :value="($notice->published_at ?? now())->format('Y-m-d\TH:i')" />
        <label class="flex items-center gap-2 text-sm font-bold"><input type="checkbox" name="is_important" value="1" class="h-5 w-5 rounded" @checked(old('is_important', $notice->is_important))> ⚠️ {{ __('Mark as important') }}</label>
        @if ($me->isSuperAdmin())
            <x-field name="branch_id" :label="__('Branch')" :blank="__('All branches')" :options="$branches->mapWithKeys(fn ($b) => [$b->id => $b->t('name')])->all()" :value="$notice->exists ? $notice->branch_id : \App\Support\BranchContext::picked()?->id" />
            <label class="flex items-center gap-2 rounded-2xl bg-green-50 p-3 text-sm font-bold text-green-700 sm:col-span-2"><input type="checkbox" name="is_public" value="1" class="h-5 w-5 rounded" @checked(old('is_public', $notice->is_public))> 🌐 {{ __('Broadcast on the public homepage') }}</label>
        @endif
        <div class="flex gap-2 sm:col-span-2"><button class="btn-primary">📢 {{ __('Publish') }}</button><a href="{{ route('app.notices') }}" class="btn-ghost">{{ __('Cancel') }}</a></div>
    </form>
    <script>
        const aud = document.getElementById('aud'), box = document.getElementById('classBox');
        const t = () => box.classList.toggle('hidden', aud.value !== 'class'); aud.addEventListener('change', t); t();
    </script>
@endsection
