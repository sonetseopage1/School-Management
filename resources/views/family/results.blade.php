@extends('layouts.app')
@section('title', __('Results'))
@section('content')
    @include('partials.child-switch')
    @if (! $student)
        <x-empty icon="🎓" :text="__('No student is linked to this account yet.')" />
    @elseif ($exams->isEmpty())
        <x-empty icon="🏆" :text="__('No results have been published yet.')" />
    @else
        <div class="no-scrollbar -mx-4 mb-4 flex gap-2 overflow-x-auto px-4 lg:mx-0 lg:px-0">
            @foreach ($exams as $e)
                <a href="{{ route('app.my.results', ['student' => $student->id, 'exam' => $e->id]) }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-extrabold {{ $exam->id === $e->id ? 'bg-brand text-white shadow-md' : 'bg-white text-slate-500' }}">{{ $e->t('name') }}</a>
            @endforeach
        </div>

        @if ($res)
            @php $row = $res['row']; @endphp
            @if ($partial)
                <div class="rounded-3xl border-b-4 border-sunshine bg-brand p-6 text-white shadow-xl">
                    <div class="text-sm font-bold opacity-80">{{ $exam->t('name') }}</div>
                    <div class="mt-1 text-2xl font-black">{{ __('Test results') }} 📝</div>
                    <div class="text-sm opacity-90">{{ __('The final result of this exam will be published later.') }}</div>
                </div>
            @else
            <div class="rounded-3xl p-6 text-white shadow-xl {{ $row['passed'] ? 'border-b-4 border-sunshine bg-brand' : 'bg-linear-to-r from-red-500 to-orange-500 shadow-red-200' }}">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <div class="text-sm font-bold opacity-80">{{ $exam->t('name') }}</div>
                        <div class="mt-1 text-3xl font-black">{{ $row['passed'] ? __('Passed') : __('Failed') }} {{ $row['passed'] ? '🎉' : '💪' }}</div>
                        <div class="text-sm opacity-90">{{ __('Total') }} {{ n(rtrim(rtrim(number_format($row['total'], 2), '0'), '.')) }}/{{ n($row['full']) }} ({{ n($row['percent']) }}%)</div>
                    </div>
                    <div class="text-right">
                        <div class="text-xs font-bold opacity-80">GPA</div>
                        <div class="text-4xl font-black">{{ n(number_format($row['gpa'], 2)) }}</div>
                        @if ($row['position'])<div class="text-sm font-bold">🥇 {{ __('Merit') }} {{ n($row['position']) }}/{{ n($res['classSize']) }}</div>@endif
                    </div>
                </div>
            </div>
            @endif

            <div class="card mt-5 divide-y divide-slate-100 !p-0">
                @foreach ($res['subjects'] as $es)
                    @php $l = $row['lines'][$es->subject_id]; $pct = $l['marks'] !== null && $es->full_marks ? $l['marks'] / $es->full_marks * 100 : 0; @endphp
                    <div class="p-4">
                        <div class="flex items-center justify-between">
                            <div class="font-black">{{ $es->subject->t('name') }}</div>
                            <div class="flex items-center gap-2"><span class="font-black">{{ $l['marks'] !== null ? n(rtrim(rtrim(number_format($l['marks'], 2), '0'), '.')) : ($l['absent'] ? 'AB' : '—') }}<span class="text-xs font-bold text-slate-400">/{{ n($es->full_marks) }}</span></span><span class="badge {{ $l['letter'] === 'F' ? 'bg-red-50 text-red-600' : 'bg-green-50 text-green-600' }}">{{ $l['letter'] }}</span></div>
                        </div>
                        <div class="mt-2 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full {{ $pct >= 80 ? 'bg-green-500' : ($pct >= 50 ? 'bg-brand' : ($pct >= 33 ? 'bg-yellow-400' : 'bg-red-500')) }}" style="width: {{ $pct }}%"></div></div>
                    </div>
                @endforeach
            </div>
            @unless ($partial)
                <div class="mt-4"><a href="{{ route('app.my.reportcard', [$exam, $student]) }}" target="_blank" class="btn-primary">🖨️ {{ __('Download / print report card') }}</a></div>
            @endunless
        @endif
    @endif
@endsection
