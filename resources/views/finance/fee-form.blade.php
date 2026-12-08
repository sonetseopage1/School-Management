@extends('layouts.app')
@section('title', __('Create invoices'))
@section('content')
    <x-head :title="__('Create invoices')" :back="route('app.fees.index')" />
    <form method="POST" action="{{ route('app.fees.store') }}" class="card grid max-w-3xl gap-4">
        @csrf
        <div class="grid grid-cols-2 gap-2">
            @foreach (['class' => '🏫 '.__('Whole class'), 'student' => '🎓 '.__('Single student')] as $k => $l)
                <label class="cursor-pointer"><input type="radio" name="scope" value="{{ $k }}" class="peer sr-only" @checked(old('scope', 'class') === $k)><span class="block rounded-2xl border-2 border-slate-100 p-3 text-center text-sm font-extrabold text-slate-500 peer-checked:border-brand peer-checked:bg-blue-50 peer-checked:text-brand">{{ $l }}</span></label>
            @endforeach
        </div>
        <div id="classBox"><x-class-section :classes="$classes" class-key="school_class_id" section-key="section_id" /></div>
        <div id="studentBox" class="hidden"><x-field name="student_id" :label="__('Student')" :blank="__('Select student')" :options="$students->mapWithKeys(fn ($s) => [$s->id => $s->name.' ('.$s->student_code.')'])->all()" /></div>
        <x-field name="title" :label="__('Fee title')" placeholder="Monthly Tuition Fee - January" required />
        <div class="grid grid-cols-2 gap-4">
            <x-field name="amount" type="number" min="1" step="0.01" :label="__('Amount')" required />
            <x-field name="due_date" type="date" :label="__('Due date')" />
        </div>
        <button class="btn-primary">💾 {{ __('Create invoices') }}</button>
    </form>
    <script>
        const radios = document.querySelectorAll('input[name=scope]');
        const t = () => { const v = document.querySelector('input[name=scope]:checked').value; document.getElementById('classBox').classList.toggle('hidden', v !== 'class'); document.getElementById('studentBox').classList.toggle('hidden', v !== 'student'); };
        radios.forEach(r => r.addEventListener('change', t)); t();
    </script>
@endsection
