@extends('layouts.app')
@php $editing = $question->exists; @endphp
@section('title', $editing ? __('Edit question') : __('Add question'))
@section('content')
    <x-head :title="$editing ? __('Edit question') : __('Add question')" :back="route('app.questions.index')" />
    <form method="POST" action="{{ $editing ? route('app.questions.update', $question) : route('app.questions.store') }}" class="card grid max-w-3xl gap-4 sm:grid-cols-2" id="qForm">
        @csrf @if ($editing) @method('PUT') @endif
        <x-field name="school_class_id" id="q_class" :label="__('Class')" :options="$classes->mapWithKeys(fn ($c) => [$c->id => $c->t('name')])->all()" :blank="__('Select class')" :value="$question->school_class_id" required />
        <div>
            <label class="label" for="q_subject">{{ __('Subject') }}</label>
            <select name="subject_id" id="q_subject" class="input" required></select>
            @error('subject_id')<p class="err">{{ $message }}</p>@enderror
        </div>
        <x-field name="type" :label="__('Question type')" :options="['mcq' => __('type.mcq'), 'fill' => __('type.fill'), 'short' => __('type.short'), 'broad' => __('type.broad')]" :value="$question->type" id="q_type" required />
        <x-field name="difficulty" :label="__('Difficulty')" :options="['easy' => __('Easy'), 'medium' => __('Medium'), 'hard' => __('Hard')]" :value="$question->difficulty" id="q_diff" />
        <x-field name="marks" type="number" min="1" :label="__('Marks')" :value="$question->marks" required id="q_marks" />
        <x-field name="chapter" :label="__('Chapter / topic')" :value="$question->chapter" id="q_chap" />
        <x-field name="text" type="textarea" rows="3" :label="__('Question')" :value="$question->text" required class="sm:col-span-2" id="q_text" />
        <div id="mcqBox" class="grid gap-4 sm:col-span-2 sm:grid-cols-2">
            @foreach (['a', 'b', 'c', 'd'] as $o)<x-field :name="'option_'.$o" :label="__('Option').' '.strtoupper($o)" :value="$question->{'option_'.$o}" :id="'q_o'.$o" />@endforeach
        </div>
        <x-field name="answer" type="textarea" rows="2" :label="__('Answer / key')" :value="$question->answer" class="sm:col-span-2" id="q_ans" :hint="__('For MCQ write the correct option letter: a, b, c or d.')" />
        <div class="flex gap-2 sm:col-span-2"><button class="btn-primary">💾 {{ __('Save') }}</button><a href="{{ route('app.questions.index') }}" class="btn-ghost">{{ __('Cancel') }}</a></div>
    </form>
    <script>
        const subjects = @json($subjects->map(fn ($s) => ['id' => $s->id, 'class' => $s->school_class_id, 'name' => $s->t('name')])->values());
        const cls = document.getElementById('q_class'), sub = document.getElementById('q_subject'), typ = document.getElementById('q_type');
        const selected = '{{ old('subject_id', $question->subject_id) }}';
        const fillSubjects = (keep) => {
            sub.innerHTML = '<option value="">' + @json(__('Select subject')) + '</option>';
            subjects.filter(s => String(s.class) === cls.value).forEach(s => { const o = new Option(s.name, s.id); if (keep && String(s.id) === selected) o.selected = true; sub.add(o); });
        };
        cls.addEventListener('change', () => fillSubjects(false)); fillSubjects(true);
        const toggle = () => document.getElementById('mcqBox').classList.toggle('hidden', typ.value !== 'mcq');
        typ.addEventListener('change', toggle); toggle();
    </script>
@endsection
