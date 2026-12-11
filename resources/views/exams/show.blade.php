@extends('layouts.app')
@section('title', $exam->t('name'))
@section('subtitle', $exam->schoolClass->t('name'))
@section('content')
    @php $isAdmin = auth()->user()->hasRole('admin'); @endphp
    <x-head :back="route('app.exams.index')">
        <a href="{{ route('app.exams.edit', $exam) }}" class="btn-soft">✏️ {{ __('Edit') }}</a>
        @if ($isAdmin)
            <form method="POST" action="{{ route('app.exams.destroy', $exam) }}" data-confirm="{{ __('Delete this exam and all marks?') }}">@csrf @method('DELETE')<button class="btn-danger">🗑️</button></form>
        @endif
    </x-head>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <a href="{{ route('app.exams.routine', $exam) }}" target="_blank" class="card flex items-center gap-3 !p-4 hover:-translate-y-0.5"><span class="text-3xl">📅</span><div><div class="font-black">{{ __('Exam routine') }}</div><div class="text-xs text-slate-500">{{ __('Printable schedule') }}</div></div></a>
        <a href="{{ route('app.exams.marks', $exam) }}" class="card flex items-center gap-3 !p-4 hover:-translate-y-0.5"><span class="text-3xl">✍️</span><div><div class="font-black">{{ __('Marks entry sheet') }}</div><div class="text-xs text-slate-500">{{ __('Enter or print marks') }}</div></div></a>
        <a href="{{ route('app.exams.results', $exam) }}" class="card flex items-center gap-3 !p-4 hover:-translate-y-0.5"><span class="text-3xl">🏆</span><div><div class="font-black">{{ __('Result sheet') }}</div><div class="text-xs text-slate-500">{{ __('Ranking & GPA') }}</div></div></a>
        <a href="{{ route('app.exams.reportcards', $exam) }}" target="_blank" class="card flex items-center gap-3 !p-4 hover:-translate-y-0.5"><span class="text-3xl">🧾</span><div><div class="font-black">{{ __('Report cards') }}</div><div class="text-xs text-slate-500">{{ __('Print all students') }}</div></div></a>
    </div>

    <div class="card mt-5 flex flex-wrap items-center justify-between gap-3 {{ $exam->is_published ? '!border-green-200 !bg-green-50' : '!border-yellow-200 !bg-yellow-50' }}">
        <div>
            <div class="font-black">{{ $exam->is_published ? '✅ '.__('Full result is published') : '🔒 '.__('Full result is not published') }}</div>
            <div class="text-sm text-slate-600">{{ $exam->is_published ? __('Guardians and students can see the result since :d.', ['d' => dfmt($exam->published_at)]) : __('Guardians and students cannot see it yet.') }}</div>
            @if ($missingMarks > 0 || $exam->examSubjects->isEmpty())
                <div class="mt-1 text-sm font-bold text-red-600">⚠️ {{ $exam->examSubjects->isEmpty() ? __('Add subjects and enter marks first.') : __(':n marks are still missing. Enter a mark, 0 or Absent for everyone.', ['n' => n($missingMarks)]) }}</div>
            @endif
        </div>
        @if ($isAdmin)
            <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('app.exams.sms', $exam) }}" class="btn-soft">📱 {{ __('Send full result SMS') }}</a>
            <form method="POST" action="{{ route('app.exams.publish', $exam) }}" data-confirm="{{ $exam->is_published ? __('Unpublish this result?') : __('Publish this result to guardians and students?') }}">@csrf<button class="{{ $exam->is_published ? 'btn-ghost' : 'btn-primary' }}" @disabled(! $exam->is_published && ($missingMarks > 0 || $exam->examSubjects->isEmpty()))>{{ $exam->is_published ? '🙈 '.__('Unpublish') : '🚀 '.__('Publish full result') }}</button></form>
            </div>
        @else
            <span class="text-xs font-bold text-slate-500">{{ __('Only an admin can publish.') }}</span>
        @endif
    </div>

    <div class="card mt-5">
        <h2 class="font-black">📅 {{ __('Exam routine & subjects') }}</h2>
        <div class="mt-3 divide-y divide-slate-100">
            @forelse ($exam->examSubjects as $es)
                <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <div class="min-w-0">
                        <div class="font-black">{{ $es->subject->t('name') }}</div>
                        <div class="text-xs text-slate-500">
                            {{ dfmt($es->exam_date, 'D, d M') }} @if ($es->start_time)· {{ \Carbon\Carbon::parse($es->start_time)->format('h:i A') }}@endif · {{ n($es->duration) }} {{ __('min') }} @if ($es->room)· {{ $es->room }}@endif
                        </div>
                    </div>
                    <div class="flex items-center gap-2 text-xs font-bold">
                        <span class="badge bg-blue-50 text-brand">{{ __('Full') }} {{ n($es->full_marks) }}</span>
                        <span class="badge bg-slate-100 text-slate-600">{{ __('Pass') }} {{ n($es->pass_marks) }}</span>
                        <a href="{{ route('app.exams.marks', [$exam, 'subject' => $es->subject_id]) }}" class="badge {{ ($markCounts[$es->subject_id] ?? 0) >= $studentCount && $studentCount ? 'bg-green-50 text-green-600' : 'bg-yellow-50 text-yellow-700' }}">✍️ {{ n($markCounts[$es->subject_id] ?? 0) }}/{{ n($studentCount) }}</a>
                        <form method="POST" action="{{ route('app.exams.subjects.remove', [$exam, $es]) }}" data-confirm="{{ __('Remove this subject and its marks?') }}">@csrf @method('DELETE')<button class="text-red-400">🗑️</button></form>
                    </div>
                    @if ($isAdmin)
                        @php $subjectMissingCount = $subjectMissing[$es->id] ?? 0; @endphp
                        <div class="flex w-full flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2 text-xs">
                            <span class="font-bold {{ $es->is_published ? 'text-green-600' : 'text-slate-500' }}">
                                {{ $es->is_published ? '✅ '.__('This subject result is published') : ($subjectMissingCount ? '⚠️ '.__(':n marks are still missing.', ['n' => n($subjectMissingCount)]) : '🔒 '.__('This subject result is not published')) }}
                            </span>
                            <span class="flex items-center gap-2">
                                <a href="{{ route('app.exams.sms', [$exam, 'subject' => $es->id]) }}" class="btn-soft !px-3 !py-1.5">📱 {{ __('Send test SMS') }}</a>
                                <form method="POST" action="{{ route('app.exams.subjects.publish', [$exam, $es]) }}" data-confirm="{{ $es->is_published ? __('Unpublish this subject result?') : __('Publish this subject result to guardians and students?') }}">@csrf<button class="{{ $es->is_published ? 'btn-ghost' : 'btn-primary' }} !px-3 !py-1.5" @disabled(! $es->is_published && $subjectMissingCount > 0)>{{ $es->is_published ? '🙈 '.__('Unpublish') : '🚀 '.__('Publish test result') }}</button></form>
                            </span>
                        </div>
                    @endif
                </div>
            @empty
                <p class="py-4 text-center text-sm text-slate-400">{{ __('No subjects added yet.') }}</p>
            @endforelse
        </div>

        @if ($available->count())
            <form method="POST" action="{{ route('app.exams.subjects.add', $exam) }}" class="mt-4 grid gap-3 rounded-2xl border-2 border-dashed border-slate-200 p-3 sm:grid-cols-6">
                @csrf
                <x-field name="subject_id" :label="__('Subject')" :options="$available->mapWithKeys(fn ($s) => [$s->id => $s->t('name')])->all()" :blank="__('Select')" required class="sm:col-span-2" id="as_sub" />
                <x-field name="exam_date" type="date" :label="__('Date')" :value="$exam->start_date?->format('Y-m-d')" id="as_date" class="sm:col-span-2" />
                <x-field name="start_time" type="time" :label="__('Start time')" value="10:00" id="as_time" class="sm:col-span-2" />
                <x-field name="full_marks" type="number" :label="__('Full marks')" value="100" required id="as_full" />
                <x-field name="pass_marks" type="number" :label="__('Pass marks')" value="33" required id="as_pass" />
                <x-field name="duration" type="number" :label="__('Duration (min)')" value="120" required id="as_dur" />
                <x-field name="room" :label="__('Room')" id="as_room" />
                <div class="self-end sm:col-span-2"><button class="btn-soft w-full">➕ {{ __('Add to routine') }}</button></div>
            </form>
        @elseif ($exam->examSubjects->isEmpty())
            <p class="mt-3 rounded-xl bg-yellow-50 p-3 text-sm text-yellow-800">{{ __('This class has no subjects yet. Add subjects in Classes first.') }}</p>
        @endif
    </div>
@endsection
