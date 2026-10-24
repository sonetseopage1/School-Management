@extends('layouts.app')
@section('title', __('Marks entry'))
@section('subtitle', $exam->t('name').' · '.$exam->schoolClass->t('name'))
@section('content')
    <x-head :back="route('app.exams.show', $exam)">
        <button onclick="window.print()" class="btn-ghost">🖨️ {{ __('Print sheet') }}</button>
    </x-head>

    @if ($exam->examSubjects->isEmpty())
        <x-empty icon="📚" :text="__('Add subjects to the exam routine first.')"><a class="btn-primary" href="{{ route('app.exams.show', $exam) }}">{{ __('Go to exam') }}</a></x-empty>
    @else
        <form method="GET" class="card no-print mb-4 grid gap-3 !p-4 sm:grid-cols-2">
            <x-field name="subject" :label="__('Subject')" :value="$es?->subject_id" :options="$exam->examSubjects->mapWithKeys(fn ($x) => [$x->subject_id => $x->subject->t('name').' ('.$x->full_marks.')'])->all()" onchange="this.form.submit()" id="mk_sub" />
            <x-field name="section" :label="__('Section')" :value="$sectionId" :blank="__('All sections')" :options="$exam->schoolClass->sections->pluck('name', 'id')->all()" onchange="this.form.submit()" id="mk_sec" />
        </form>

        <form method="POST" action="{{ route('app.exams.marks.save', $exam) }}">
            @csrf
            <input type="hidden" name="subject_id" value="{{ $es->subject_id }}">
            <div class="card print-page !p-0">
                <div class="flex items-center justify-between border-b border-slate-100 p-4">
                    <div class="font-black">{{ $es->subject->t('name') }}</div>
                    <div class="text-xs font-bold text-slate-500">{{ __('Full marks') }}: {{ n($es->full_marks) }} · {{ __('Pass') }}: {{ n($es->pass_marks) }}</div>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($students as $s)
                        @php $m = $marks[$s->id] ?? null; @endphp
                        <div class="flex items-center gap-3 px-4 py-2.5">
                            <div class="w-8 text-center text-xs font-black text-slate-400">{{ n($s->roll ?? '—') }}</div>
                            <div class="min-w-0 flex-1 truncate font-bold">{{ $s->t('name') }}</div>
                            <label class="no-print flex items-center gap-1 text-xs font-bold text-slate-400"><input type="checkbox" name="absent[{{ $s->id }}]" value="1" class="h-4 w-4 rounded" @checked($m?->absent)> {{ __('Abs') }}</label>
                            <input type="number" step="0.01" min="0" max="{{ $es->full_marks }}" inputmode="decimal" name="marks[{{ $s->id }}]" value="{{ $m && $m->marks !== null ? rtrim(rtrim((string) $m->marks, '0'), '.') : '' }}" class="input !w-24 text-center font-black" placeholder="—">
                        </div>
                    @empty
                        <p class="p-6 text-center text-sm text-slate-400">{{ __('No students.') }}</p>
                    @endforelse
                </div>
            </div>
            <div class="no-print safe-bottom sticky bottom-20 z-20 mt-4 lg:bottom-4"><button class="btn-primary w-full py-4 text-base shadow-2xl">💾 {{ __('Save marks') }}</button></div>
        </form>
    @endif
@endsection
