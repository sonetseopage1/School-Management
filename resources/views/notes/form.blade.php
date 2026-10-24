@extends('layouts.app')
@php $editing = $note->exists; @endphp
@section('title', $editing ? __('Edit note') : __('Share a note'))
@section('content')
    <x-head :title="$editing ? __('Edit note') : __('Share a note')" :back="route('app.notes')" />
    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('app.notes.update', $note) : route('app.notes.store') }}" class="card grid max-w-3xl gap-4">
        @csrf @if ($editing) @method('PUT') @endif
        <x-class-section :classes="$classes" :class-id="$note->school_class_id" :section-id="$note->section_id" class-key="school_class_id" section-key="section_id" :required="true" :section-blank="__('Whole class')" />
        <div>
            <label class="label" for="n_sub">{{ __('Subject') }}</label>
            <select name="subject_id" id="n_sub" class="input"></select>
        </div>
        <x-field name="title" :label="__('Title')" :value="$note->title" required id="n_title" />
        <x-field name="body" type="textarea" rows="7" :label="__('Note / homework / instructions')" :value="$note->body" id="n_body" />
        <x-field name="attachment" type="file" :label="__('Attachment (PDF, image, document)')" id="n_att" />
        <p class="text-xs text-slate-400">💡 {{ __('Students and guardians of the selected class will see this note instantly.') }}</p>
        <div class="flex gap-2"><button class="btn-primary">📒 {{ __('Share') }}</button><a href="{{ route('app.notes') }}" class="btn-ghost">{{ __('Cancel') }}</a></div>
    </form>
    <script>
        const subjects = @json($subjects->map(fn ($s) => ['id' => $s->id, 'class' => $s->school_class_id, 'name' => $s->t('name')])->values());
        const cls = document.querySelector('select[name=school_class_id]'), sub = document.getElementById('n_sub'), cur = '{{ old('subject_id', $note->subject_id) }}';
        const fill = (keep) => { sub.innerHTML = '<option value="">' + @json(__('General')) + '</option>'; subjects.filter(s => String(s.class) === cls.value).forEach(s => { const o = new Option(s.name, s.id); if (keep && String(s.id) === cur) o.selected = true; sub.add(o); }); };
        cls.addEventListener('change', () => fill(false)); fill(true);
    </script>
@endsection
