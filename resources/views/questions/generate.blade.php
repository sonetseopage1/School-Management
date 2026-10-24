@extends('layouts.app')
@section('title', __('Generate question paper'))
@section('content')
    <x-head :title="__('Generate question paper')" :sub="__('Pick how many questions of each type — we will choose them randomly from the question bank.')" :back="route('app.papers.index')" />

    <form method="POST" action="{{ route('app.papers.store') }}" class="card grid max-w-3xl gap-4 sm:grid-cols-2">
        @csrf
        <x-field name="school_class_id" id="g_class" :label="__('Class')" :options="$classes->mapWithKeys(fn ($c) => [$c->id => $c->t('name')])->all()" :blank="__('Select class')" required />
        <div>
            <label class="label" for="g_subject">{{ __('Subject') }} <span class="text-red-400">*</span></label>
            <select name="subject_id" id="g_subject" class="input" required></select>
            @error('subject_id')<p class="err">{{ $message }}</p>@enderror
        </div>
        <x-field name="title" id="g_title" :label="__('Paper title')" placeholder="Half Yearly Examination" required class="sm:col-span-2" />
        <x-field name="exam_id" id="g_exam" :label="__('Link to exam (optional)')" :blank="__('— None —')" :options="$exams->mapWithKeys(fn ($e) => [$e->id => $e->t('name').' · '.$e->schoolClass->t('name')])->all()" />
        <x-field name="duration" id="g_dur" type="number" :label="__('Duration (min)')" value="120" required />

        <div class="rounded-2xl bg-slate-50 p-4 sm:col-span-2">
            <h2 class="mb-3 font-black">🔢 {{ __('Number of questions') }}</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach (['mcq' => 10, 'fill' => 0, 'short' => 5, 'broad' => 3] as $t => $d)
                    <div>
                        <label class="label" for="cnt_{{ $t }}">{{ __('type.'.$t) }}</label>
                        <input type="number" min="0" max="50" id="cnt_{{ $t }}" name="count[{{ $t }}]" value="{{ old('count.'.$t, $d) }}" class="input text-center font-black">
                        <div class="avail mt-1 text-center text-[11px] text-slate-400" data-type="{{ $t }}"></div>
                    </div>
                @endforeach
            </div>
            @error('count')<p class="err">{{ $message }}</p>@enderror
        </div>

        <x-field name="difficulty" id="g_diff" :label="__('Difficulty (optional)')" :blank="__('Any')" :options="['easy' => __('Easy'), 'medium' => __('Medium'), 'hard' => __('Hard')]" />
        <x-field name="chapter" id="g_chap" :label="__('Chapter filter (optional)')" />
        <x-field name="instructions" id="g_ins" type="textarea" rows="2" :label="__('Instructions')" :value="__('Answer all the questions. Write neatly.')" class="sm:col-span-2" />
        <div class="sm:col-span-2"><button class="btn-primary w-full py-4 text-base">⚡ {{ __('Generate paper') }}</button></div>
    </form>
    <script>
        const subjects = @json($subjects->map(fn ($s) => ['id' => $s->id, 'class' => $s->school_class_id, 'name' => $s->t('name')])->values());
        const available = @json($available);
        const cls = document.getElementById('g_class'), sub = document.getElementById('g_subject');
        const fill = () => { sub.innerHTML = '<option value="">' + @json(__('Select subject')) + '</option>'; subjects.filter(s => String(s.class) === cls.value).forEach(s => sub.add(new Option(s.name, s.id))); show(); };
        const show = () => document.querySelectorAll('.avail').forEach(el => { const n = (available[sub.value] || {})[el.dataset.type] || 0; el.textContent = @json(__('available')) + ': ' + n; });
        cls.addEventListener('change', fill); sub.addEventListener('change', show); fill();
    </script>
@endsection
