@extends('layouts.app')
@section('title', __('Attendance'))
@section('content')
    <x-head :title="__('Take attendance')">
        <a href="{{ route('app.attendance.report', request()->only('class', 'section')) }}" class="btn-ghost">📊 {{ __('Monthly report') }}</a>
    </x-head>

    <form method="GET" class="card mb-4 space-y-3 !p-4">
        <x-class-section :classes="$classes" :class-id="$classId" :section-id="$sectionId" :submit="true" />
        <x-field name="date" type="date" :label="__('Date')" :value="$date" :max="today()->toDateString()" onchange="this.form.submit()" />
    </form>

    @if (! $classId)
        <x-empty icon="✅" :text="__('Select a class to start taking attendance.')" />
    @elseif ($students->isEmpty())
        <x-empty icon="🎓" :text="__('No active students in this class/section.')" />
    @else
        <form method="POST" action="{{ route('app.attendance.store') }}" id="attForm">
            @csrf
            <input type="hidden" name="school_class_id" value="{{ $classId }}">
            <input type="hidden" name="section_id" value="{{ $sectionId }}">
            <input type="hidden" name="date" value="{{ $date }}">

            <div class="no-scrollbar mb-3 flex items-center gap-2 overflow-x-auto">
                <span class="shrink-0 text-xs font-extrabold text-slate-500">{{ __('Mark all') }}:</span>
                <button type="button" data-mark="present" data-scope="#attForm" class="btn-soft btn-sm shrink-0">✅ {{ __('Present') }}</button>
                <button type="button" data-mark="absent" data-scope="#attForm" class="btn-danger btn-sm shrink-0">❌ {{ __('Absent') }}</button>
                <span class="ml-auto shrink-0 text-xs text-slate-400">{{ dfmt($date, 'l, d F Y') }} · {{ n($students->count()) }}</span>
            </div>

            <div class="card divide-y divide-slate-100 !p-0">
                @foreach ($students as $s)
                    @php $cur = $existing[$s->id]->status ?? 'present'; @endphp
                    <div class="flex items-center gap-3 p-3">
                        <img src="{{ $s->photoUrl() }}" class="h-11 w-11 shrink-0 rounded-xl object-cover" alt="">
                        <div class="min-w-0 flex-1">
                            <div class="truncate font-bold">{{ $s->t('name') }}</div>
                            <div class="text-xs text-slate-400">{{ __('Roll') }} {{ n($s->roll ?? '—') }}</div>
                        </div>
                        <div class="flex shrink-0 gap-1">
                            @foreach (['present' => ['P', 'peer-checked:bg-green-500', 'text-green-600 bg-green-50'], 'absent' => ['A', 'peer-checked:bg-red-500', 'text-red-500 bg-red-50'], 'late' => ['L', 'peer-checked:bg-yellow-400', 'text-yellow-600 bg-yellow-50'], 'leave' => ['Lv', 'peer-checked:bg-blue-500', 'text-blue-600 bg-blue-50']] as $st => [$lbl, $on, $off])
                                <label class="cursor-pointer" title="{{ __(ucfirst($st)) }}">
                                    <input type="radio" name="status[{{ $s->id }}]" value="{{ $st }}" class="peer sr-only" @checked($cur === $st)>
                                    <span class="flex h-10 w-10 items-center justify-center rounded-xl text-xs font-black transition {{ $off }} {{ $on }} peer-checked:text-white">{{ $lbl }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="safe-bottom sticky bottom-20 z-20 mt-4 lg:bottom-4">
                <button class="btn-primary w-full py-4 text-base shadow-2xl">💾 {{ __('Save attendance') }}</button>
            </div>
            <p class="mt-2 text-center text-xs text-slate-400">P = {{ __('Present') }} · A = {{ __('Absent') }} · L = {{ __('Late') }} · Lv = {{ __('Leave') }}</p>
        </form>
    @endif
@endsection
