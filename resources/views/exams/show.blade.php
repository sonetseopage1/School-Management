@extends('layouts.app')
@section('title', $exam->t('name'))
@section('subtitle', $exam->schoolClass->t('name'))
@section('content')
    @php
        $isAdmin = auth()->user()->hasRole('admin');
        $noSubjects = $exam->examSubjects->isEmpty();
        $marksDone = ! $noSubjects && $missingMarks === 0;
        $publishedSubjects = $exam->examSubjects->where('is_published', true)->count();
        $steps = [
            ['📚', __('Subjects'), $noSubjects ? __('Add subjects') : n($exam->examSubjects->count()).' '.__('subjects'), ! $noSubjects],
            ['✍️', __('Marks'), $noSubjects ? '—' : n($progress['percent']).'% '.__('entered'), $marksDone],
            ['🔍', __('Check'), __('Result sheet'), $marksDone],
            ['🚀', __('Publish & SMS'), $exam->is_published ? __('Published') : __('Not published'), $exam->is_published],
        ];
        $current = collect($steps)->search(fn ($s) => ! $s[3]);
        $stageLabel = ['setup' => __('Setup'), 'marking' => __('Marks in progress'), 'ready' => __('Ready to publish'), 'published' => __('Published')];
        $stageDot = ['setup' => 'bg-slate-300', 'marking' => 'bg-yellow-400', 'ready' => 'bg-sky-400', 'published' => 'bg-green-400'];
    @endphp

    <x-head :back="route('app.exams.index')">
        <a href="{{ route('app.exams.edit', $exam) }}" class="btn-soft">✏️ {{ __('Edit') }}</a>
        @if ($isAdmin)
            <form method="POST" action="{{ route('app.exams.destroy', $exam) }}" data-confirm="{{ __('Delete this exam and all marks?') }}">@csrf @method('DELETE')<button class="btn-danger">🗑️</button></form>
        @endif
    </x-head>

    {{-- hero --}}
    <section class="relative overflow-hidden rounded-3xl border-b-4 border-sunshine bg-brand p-6 text-white shadow-xl lg:p-8">
        <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-white/5"></div>
        <div class="pointer-events-none absolute -bottom-20 right-24 h-40 w-40 rounded-full bg-sunshine/10"></div>
        <div class="relative flex flex-wrap items-start justify-between gap-6">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-white/70">
                    <span>🎓 {{ $exam->schoolClass->t('name') }}</span>
                    @if ($exam->academic_year)<span>· {{ n($exam->academic_year) }}</span>@endif
                    @if ($exam->start_date)<span>· 📅 {{ dfmt($exam->start_date) }}@if ($exam->end_date) → {{ dfmt($exam->end_date) }}@endif</span>@endif
                </div>
                <h2 class="mt-2 font-display text-3xl font-black leading-tight lg:text-4xl">{{ $exam->t('name') }}</h2>
                <span class="mt-3 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-bold"><span class="h-2 w-2 rounded-full {{ $stageDot[$stage] }}"></span>{{ $stageLabel[$stage] }}</span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($noSubjects)
                    <a href="#add-subject" onclick="document.getElementById('add-subject')?.setAttribute('open', '')" class="btn bg-sunshine text-brand hover:brightness-110">➕ {{ __('Add first subject') }}</a>
                @elseif ($stage === 'marking')
                    <a href="{{ route('app.exams.marks', $exam) }}" class="btn bg-sunshine text-brand hover:brightness-110">✍️ {{ __('Enter marks') }}</a>
                @elseif ($stage === 'ready' && $isAdmin)
                    <form method="POST" action="{{ route('app.exams.publish', $exam) }}" data-confirm="{{ __('Publish this result to guardians and students?') }}">@csrf<button class="btn bg-sunshine text-brand hover:brightness-110">🚀 {{ __('Publish full result') }}</button></form>
                @elseif ($stage === 'published')
                    <a href="{{ route('app.exams.report', $exam) }}" class="btn bg-sunshine text-brand hover:brightness-110">📊 {{ __('Result report') }}</a>
                @endif
            </div>
        </div>

        <div class="relative mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ([
                ['📚', __('Subjects'), n($exam->examSubjects->count())],
                ['🎓', __('Students'), n($studentCount)],
                ['✍️', __('Marks entered'), n($progress['percent']).'%'],
                ['✅', __('Published'), $exam->is_published ? __('Full result') : n($publishedSubjects).'/'.n($exam->examSubjects->count())],
            ] as [$icon, $label, $value])
                <div class="rounded-2xl bg-white/10 px-4 py-3">
                    <div class="text-[11px] font-bold uppercase tracking-wide text-white/60">{{ $icon }} {{ $label }}</div>
                    <div class="mt-0.5 text-2xl font-black">{{ $value }}</div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- steps --}}
    <ol class="mt-5 grid grid-cols-4">
        @foreach ($steps as $i => [$icon, $label, $note, $done])
            <li class="relative px-1 text-center @if (! $loop->last) after:absolute after:left-1/2 after:top-[18px] after:h-0.5 after:w-full {{ $done ? 'after:bg-green-400' : 'after:bg-slate-200' }} @endif">
                <span class="relative z-10 mx-auto flex h-9 w-9 items-center justify-center rounded-full border-2 text-sm font-black {{ $done ? 'border-green-500 bg-green-500 text-white' : ($current === $i ? 'border-brand bg-white text-brand ring-4 ring-brand/15' : 'border-slate-200 bg-white text-slate-400') }}">{{ $done ? '✓' : n($i + 1) }}</span>
                <div class="mt-2 text-xs font-black sm:text-sm {{ $current === $i ? 'text-brand' : '' }}">{{ $icon }} <span class="hidden sm:inline">{{ $label }}</span></div>
                <div class="text-[11px] text-slate-500 sm:text-xs"><span class="sm:hidden">{{ $label }}<br></span>{{ $note }}</div>
            </li>
        @endforeach
    </ol>

    {{-- subjects --}}
    <div class="mt-8 flex items-center justify-between gap-3">
        <h2 class="text-xl font-black">📚 {{ __('Subjects & tests') }}</h2>
        @if ($available->count())
            <a href="#add-subject" onclick="document.getElementById('add-subject')?.setAttribute('open', '')" class="btn-soft btn-sm">➕ {{ __('Add a subject to this exam') }}</a>
        @endif
    </div>

    <div class="mt-3 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($exam->examSubjects as $es)
            @php
                $entered = $markCounts[$es->subject_id] ?? 0;
                $percent = $studentCount ? min(100, (int) floor($entered / $studentCount * 100)) : 0;
                $missing = $subjectMissing[$es->id] ?? 0;
                $accent = $es->is_published ? 'border-t-green-500' : ($missing === 0 && $studentCount ? 'border-t-brand' : ($entered ? 'border-t-yellow-400' : 'border-t-slate-200'));
            @endphp
            <div class="card flex flex-col border-t-4 {{ $accent }} !p-0">
                <div class="flex items-start gap-3 p-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-lg font-black text-brand">{{ mb_strtoupper(mb_substr($es->subject->t('name'), 0, 1)) }}</span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-lg font-black leading-tight">{{ $es->subject->t('name') }}</div>
                        <div class="mt-0.5 text-xs text-slate-500">
                            {{ dfmt($es->exam_date, 'D, d M') }}@if ($es->start_time) · {{ \Carbon\Carbon::parse($es->start_time)->format('h:i A') }}@endif · {{ n($es->duration) }} {{ __('min') }}@if ($es->room) · {{ $es->room }}@endif
                        </div>
                    </div>
                    <form method="POST" action="{{ route('app.exams.subjects.remove', [$exam, $es]) }}" data-confirm="{{ __('Remove this subject and its marks?') }}">@csrf @method('DELETE')<button class="px-1 text-slate-300 hover:text-red-500" aria-label="{{ __('Delete') }}">🗑️</button></form>
                </div>

                <div class="px-4">
                    <div class="flex items-end justify-between">
                        <div><span class="text-3xl font-black {{ $missing ? '' : 'text-green-600' }}">{{ n($entered) }}</span><span class="text-sm font-bold text-slate-400">/{{ n($studentCount) }}</span> <span class="text-xs font-bold text-slate-500">{{ __('marks entered') }}</span></div>
                        <span class="text-xs font-bold {{ $missing ? 'text-yellow-700' : 'text-green-600' }}">{{ $missing ? n($missing).' '.__('left') : '✓' }}</span>
                    </div>
                    <div class="mt-2 h-2.5 rounded-full bg-slate-100"><div class="h-2.5 rounded-full {{ $missing ? 'bg-yellow-400' : 'bg-green-500' }}" style="width: {{ $percent }}%"></div></div>
                    <div class="mt-3 flex flex-wrap gap-1.5 text-[11px] font-bold">
                        <span class="badge bg-blue-50 text-brand">{{ __('Full') }} {{ n($es->full_marks) }}</span>
                        <span class="badge bg-slate-100 text-slate-600">{{ __('Pass') }} {{ n($es->pass_marks) }}</span>
                        <span class="badge {{ $es->is_published ? 'bg-green-50 text-green-600' : 'bg-slate-100 text-slate-500' }}">{{ $es->is_published ? '✅ '.__('Published') : '🔒 '.__('Not published') }}</span>
                    </div>
                </div>

                <div class="mt-auto flex flex-wrap items-center gap-2 p-4 pt-4">
                    <a href="{{ route('app.exams.marks', [$exam, 'subject' => $es->subject_id]) }}" class="{{ $missing ? 'btn-primary' : 'btn-soft' }} btn-sm flex-1">✍️ {{ $missing ? __('Enter marks') : __('Edit marks') }}</a>
                    @if ($isAdmin)
                        <a href="{{ route('app.exams.sms', [$exam, 'subject' => $es->id]) }}" class="btn-ghost btn-sm" title="{{ __('Send test SMS') }}">📱 SMS</a>
                        <form method="POST" action="{{ route('app.exams.subjects.publish', [$exam, $es]) }}" data-confirm="{{ $es->is_published ? __('Unpublish this subject result?') : __('Publish this subject result to guardians and students?') }}">@csrf
                            <button class="{{ $es->is_published ? 'btn-ghost' : 'btn-soft' }} btn-sm" @disabled(! $es->is_published && $missing > 0) @if (! $es->is_published && $missing > 0) title="{{ __(':n marks are still missing.', ['n' => n($missing)]) }}" @endif>{{ $es->is_published ? '🙈 '.__('Unpublish') : '🚀 '.__('Publish') }}</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="card col-span-full py-12 text-center">
                <div class="text-5xl">📚</div>
                <p class="mt-3 font-black">{{ __('No subjects added yet.') }}</p>
                <p class="text-sm text-slate-500">{{ __('Start by adding the first subject below.') }}</p>
            </div>
        @endforelse
    </div>

    @if ($available->count())
        <details id="add-subject" class="card mt-4 !p-0" @if ($noSubjects) open @endif>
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
        <p class="mt-4 rounded-xl bg-yellow-50 p-3 text-sm text-yellow-800">{{ __('This class has no subjects yet. Add subjects in Classes first.') }}</p>
    @endif

    {{-- full result --}}
    <h2 class="mt-8 text-xl font-black">🏆 {{ __('Full exam result') }}</h2>
    <div class="mt-3 grid gap-4 lg:grid-cols-3">
        <div class="card {{ $exam->is_published ? '!border-green-200 !bg-green-50' : '' }}">
            <p class="text-sm font-black {{ $exam->is_published ? 'text-green-600' : 'text-slate-600' }}">
                {{ $exam->is_published ? '✅ '.__('Published on :d', ['d' => dfmt($exam->published_at)]) : '🔒 '.__('Not published yet') }}
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ $exam->is_published ? __('Guardians and students can see the result since :d.', ['d' => dfmt($exam->published_at)]) : __('Guardians and students cannot see it yet.') }}</p>
            @if (! $exam->is_published && ($missingMarks > 0 || $noSubjects))
                <p class="mt-2 text-xs font-bold text-red-600">⚠️ {{ $noSubjects ? __('Add subjects and enter marks first.') : __(':n marks are still missing. Enter a mark, 0 or Absent for everyone.', ['n' => n($missingMarks)]) }}</p>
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

        <div class="grid grid-cols-2 gap-3 lg:col-span-2 lg:grid-cols-3">
            @foreach ([
                [route('app.exams.report', $exam), '📊', __('Result report'), __('Merit list & analysis'), false],
                [route('app.exams.results', $exam), '🏆', __('Result sheet'), __('Ranking & GPA'), false],
                [route('app.exams.reportcards', $exam), '🧾', __('Report cards'), __('Print all students'), true],
                [route('app.exams.routine', $exam), '📅', __('Exam routine'), __('Printable schedule'), true],
                [route('app.exams.marks', $exam), '✍️', __('Marks entry sheet'), __('Enter or print marks'), false],
            ] as [$href, $icon, $label, $note, $blank])
                <a href="{{ $href }}" @if ($blank) target="_blank" @endif class="card flex flex-col gap-1 !p-4 transition hover:-translate-y-0.5 hover:border-brand">
                    <span class="text-3xl">{{ $icon }}</span>
                    <span class="mt-1 text-sm font-black">{{ $label }}</span>
                    <span class="text-xs text-slate-500">{{ $note }}</span>
                </a>
            @endforeach
        </div>
    </div>
@endsection
