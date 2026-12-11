@extends('layouts.app')
@section('title', $exam->t('name'))
@section('subtitle', $exam->schoolClass->t('name'))
@section('content')
    @php
        $isAdmin = auth()->user()->hasRole('admin');
        $noSubjects = $exam->examSubjects->isEmpty();
        $marksDone = ! $noSubjects && $missingMarks === 0;
        $steps = [
            ['📚', __('Subjects'), $noSubjects ? __('Add subjects') : n($exam->examSubjects->count()).' '.__('subjects'), ! $noSubjects],
            ['✍️', __('Marks'), $noSubjects ? '—' : n($progress['percent']).'% '.__('entered'), $marksDone],
            ['🔍', __('Check'), __('Result sheet'), $marksDone],
            ['🚀', __('Publish & SMS'), $exam->is_published ? __('Published') : __('Not published'), $exam->is_published],
        ];
        $current = collect($steps)->search(fn ($s) => ! $s[3]);
        $stageStyle = ['setup' => 'bg-slate-100 text-slate-600', 'marking' => 'bg-yellow-50 text-yellow-700', 'ready' => 'bg-blue-50 text-brand', 'published' => 'bg-green-50 text-green-600'];
        $stageLabel = ['setup' => __('Setup'), 'marking' => __('Marks in progress'), 'ready' => __('Ready to publish'), 'published' => __('Published')];
    @endphp

    <x-head :back="route('app.exams.index')">
        <span class="badge {{ $stageStyle[$stage] }}">{{ $stageLabel[$stage] }}</span>
        <a href="{{ route('app.exams.edit', $exam) }}" class="btn-soft">✏️ {{ __('Edit') }}</a>
        @if ($isAdmin)
            <form method="POST" action="{{ route('app.exams.destroy', $exam) }}" data-confirm="{{ __('Delete this exam and all marks?') }}">@csrf @method('DELETE')<button class="btn-danger">🗑️</button></form>
        @endif
    </x-head>

    {{-- steps --}}
    <ol class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ($steps as $i => [$icon, $label, $note, $done])
            <li class="card flex items-center gap-3 !p-3 {{ $done ? '!border-green-200 !bg-green-50' : ($current === $i ? '!border-brand ring-2 ring-brand/20' : '') }}">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-black {{ $done ? 'bg-green-500 text-white' : ($current === $i ? 'bg-brand text-white' : 'bg-slate-100 text-slate-400') }}">{{ $done ? '✓' : n($i + 1) }}</span>
                <div class="min-w-0">
                    <div class="truncate text-sm font-black">{{ $icon }} {{ $label }}</div>
                    <div class="truncate text-xs text-slate-500">{{ $note }}</div>
                </div>
            </li>
        @endforeach
    </ol>

    <div class="mt-5 grid items-start gap-5 lg:grid-cols-3">
        {{-- subjects --}}
        <div class="space-y-4 lg:col-span-2">
            <div class="card !p-0">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 p-4">
                    <h2 class="font-black">📚 {{ __('Subjects & tests') }}</h2>
                    <div class="text-xs text-slate-500">{{ n($studentCount) }} {{ __('students') }}</div>
                </div>

                @forelse ($exam->examSubjects as $es)
                    @php
                        $entered = $markCounts[$es->subject_id] ?? 0;
                        $percent = $studentCount ? min(100, (int) floor($entered / $studentCount * 100)) : 0;
                        $missing = $subjectMissing[$es->id] ?? 0;
                    @endphp
                    <div class="border-b border-slate-100 p-4 last:border-b-0">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-base font-black">{{ $es->subject->t('name') }}</span>
                                    <span class="badge {{ $es->is_published ? 'bg-green-50 text-green-600' : 'bg-slate-100 text-slate-500' }}">{{ $es->is_published ? '✅ '.__('Published') : __('Not published') }}</span>
                                </div>
                                <div class="mt-0.5 text-xs text-slate-500">
                                    {{ dfmt($es->exam_date, 'D, d M') }}@if ($es->start_time) · {{ \Carbon\Carbon::parse($es->start_time)->format('h:i A') }}@endif · {{ n($es->duration) }} {{ __('min') }}@if ($es->room) · {{ $es->room }}@endif
                                </div>
                            </div>
                            <div class="flex items-center gap-2 text-xs font-bold">
                                <span class="badge bg-blue-50 text-brand">{{ __('Full') }} {{ n($es->full_marks) }}</span>
                                <span class="badge bg-slate-100 text-slate-600">{{ __('Pass') }} {{ n($es->pass_marks) }}</span>
                                <form method="POST" action="{{ route('app.exams.subjects.remove', [$exam, $es]) }}" data-confirm="{{ __('Remove this subject and its marks?') }}">@csrf @method('DELETE')<button class="px-1 text-red-400" aria-label="{{ __('Delete') }}">🗑️</button></form>
                            </div>
                        </div>

                        <div class="mt-3">
                            <div class="flex items-center justify-between text-xs font-bold">
                                <span class="{{ $missing ? 'text-yellow-700' : 'text-green-600' }}">✍️ {{ n($entered) }}/{{ n($studentCount) }} {{ __('marks entered') }}</span>
                                @if ($missing)<span class="text-slate-400">{{ n($missing) }} {{ __('left') }}</span>@endif
                            </div>
                            <div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full {{ $missing ? 'bg-yellow-400' : 'bg-green-500' }}" style="width: {{ $percent }}%"></div></div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <a href="{{ route('app.exams.marks', [$exam, 'subject' => $es->subject_id]) }}" class="{{ $missing ? 'btn-primary' : 'btn-soft' }} btn-sm">✍️ {{ $missing ? __('Enter marks') : __('Edit marks') }}</a>
                            @if ($isAdmin)
                                <a href="{{ route('app.exams.sms', [$exam, 'subject' => $es->id]) }}" class="btn-ghost btn-sm">📱 {{ __('Send test SMS') }}</a>
                                <form method="POST" action="{{ route('app.exams.subjects.publish', [$exam, $es]) }}" data-confirm="{{ $es->is_published ? __('Unpublish this subject result?') : __('Publish this subject result to guardians and students?') }}">@csrf
                                    <button class="{{ $es->is_published ? 'btn-ghost' : 'btn-soft' }} btn-sm" @disabled(! $es->is_published && $missing > 0) @if (! $es->is_published && $missing > 0) title="{{ __(':n marks are still missing.', ['n' => n($missing)]) }}" @endif>{{ $es->is_published ? '🙈 '.__('Unpublish') : '🚀 '.__('Publish test result') }}</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="p-8 text-center text-sm text-slate-400">{{ __('No subjects added yet.') }}<br>{{ __('Start by adding the first subject below.') }}</p>
                @endforelse
            </div>

            @if ($available->count())
                <details class="card !p-0" @if ($noSubjects) open @endif>
                    <summary class="cursor-pointer list-none p-4 font-black">➕ {{ __('Add a subject to this exam') }}</summary>
                    <form method="POST" action="{{ route('app.exams.subjects.add', $exam) }}" class="grid gap-3 border-t border-slate-100 p-4 sm:grid-cols-6">
                        @csrf
                        <x-field name="subject_id" :label="__('Subject')" :options="$available->mapWithKeys(fn ($s) => [$s->id => $s->t('name')])->all()" :blank="__('Select')" required class="sm:col-span-2" id="as_sub" />
                        <x-field name="exam_date" type="date" :label="__('Date')" :value="$exam->start_date?->format('Y-m-d')" id="as_date" class="sm:col-span-2" />
                        <x-field name="start_time" type="time" :label="__('Start time')" value="10:00" id="as_time" class="sm:col-span-2" />
                        <x-field name="full_marks" type="number" :label="__('Full marks')" value="100" required id="as_full" />
                        <x-field name="pass_marks" type="number" :label="__('Pass marks')" value="33" required id="as_pass" />
                        <x-field name="duration" type="number" :label="__('Duration (min)')" value="120" required id="as_dur" />
                        <x-field name="room" :label="__('Room')" id="as_room" />
                        <div class="self-end sm:col-span-2"><button class="btn-primary w-full">➕ {{ __('Add to routine') }}</button></div>
                    </form>
                </details>
            @elseif ($noSubjects)
                <p class="rounded-xl bg-yellow-50 p-3 text-sm text-yellow-800">{{ __('This class has no subjects yet. Add subjects in Classes first.') }}</p>
            @endif
        </div>

        {{-- full result --}}
        <aside class="space-y-4 lg:sticky lg:top-24">
            <div class="card {{ $exam->is_published ? '!border-green-200 !bg-green-50' : '' }}">
                <h2 class="font-black">🏆 {{ __('Full exam result') }}</h2>
                <p class="mt-1 text-sm font-bold {{ $exam->is_published ? 'text-green-600' : 'text-slate-500' }}">
                    {{ $exam->is_published ? '✅ '.__('Published on :d', ['d' => dfmt($exam->published_at)]) : '🔒 '.__('Not published yet') }}
                </p>
                @if (! $exam->is_published && ($missingMarks > 0 || $noSubjects))
                    <p class="mt-1 text-xs font-bold text-red-600">⚠️ {{ $noSubjects ? __('Add subjects and enter marks first.') : __(':n marks are still missing. Enter a mark, 0 or Absent for everyone.', ['n' => n($missingMarks)]) }}</p>
                @endif

                @if ($isAdmin)
                    <div class="mt-4 grid gap-2">
                        <form method="POST" action="{{ route('app.exams.publish', $exam) }}" data-confirm="{{ $exam->is_published ? __('Unpublish this result?') : __('Publish this result to guardians and students?') }}">@csrf
                            <button class="{{ $exam->is_published ? 'btn-ghost' : 'btn-primary' }} w-full" @disabled(! $exam->is_published && ($missingMarks > 0 || $noSubjects))>{{ $exam->is_published ? '🙈 '.__('Unpublish') : '🚀 '.__('Publish full result') }}</button>
                        </form>
                        <a href="{{ route('app.exams.sms', $exam) }}" class="btn-soft w-full">📱 {{ __('Send full result SMS') }}</a>
                    </div>
                @else
                    <p class="mt-3 text-xs font-bold text-slate-500">{{ __('Only an admin can publish.') }}</p>
                @endif
            </div>

            <div class="card !p-2">
                <a href="{{ route('app.exams.report', $exam) }}" class="flex items-center gap-3 rounded-2xl p-3 hover:bg-slate-50"><span class="text-2xl">📊</span><div><div class="text-sm font-black">{{ __('Result report') }}</div><div class="text-xs text-slate-500">{{ __('Merit list & analysis') }}</div></div></a>
                <a href="{{ route('app.exams.results', $exam) }}" class="flex items-center gap-3 rounded-2xl p-3 hover:bg-slate-50"><span class="text-2xl">🏆</span><div><div class="text-sm font-black">{{ __('Result sheet') }}</div><div class="text-xs text-slate-500">{{ __('Ranking & GPA') }}</div></div></a>
                <a href="{{ route('app.exams.reportcards', $exam) }}" target="_blank" class="flex items-center gap-3 rounded-2xl p-3 hover:bg-slate-50"><span class="text-2xl">🧾</span><div><div class="text-sm font-black">{{ __('Report cards') }}</div><div class="text-xs text-slate-500">{{ __('Print all students') }}</div></div></a>
                <a href="{{ route('app.exams.routine', $exam) }}" target="_blank" class="flex items-center gap-3 rounded-2xl p-3 hover:bg-slate-50"><span class="text-2xl">📅</span><div><div class="text-sm font-black">{{ __('Exam routine') }}</div><div class="text-xs text-slate-500">{{ __('Printable schedule') }}</div></div></a>
                <a href="{{ route('app.exams.marks', $exam) }}" class="flex items-center gap-3 rounded-2xl p-3 hover:bg-slate-50"><span class="text-2xl">✍️</span><div><div class="text-sm font-black">{{ __('Marks entry sheet') }}</div><div class="text-xs text-slate-500">{{ __('Enter or print marks') }}</div></div></a>
            </div>
        </aside>
    </div>
@endsection
