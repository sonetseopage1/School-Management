@extends('layouts.app')
@section('title', __('Result report'))
@section('subtitle', $exam->t('name').' · '.$exam->schoolClass->t('name'))
@section('content')
    @php
        $fmt = fn ($v) => n(rtrim(rtrim(number_format((float) $v, 2), '0'), '.'));
        $badge = ['A+' => 'bg-green-100 text-green-700', 'A' => 'bg-green-50 text-green-600', 'A-' => 'bg-lime-50 text-lime-700', 'B' => 'bg-blue-50 text-blue-600', 'C' => 'bg-yellow-50 text-yellow-700', 'D' => 'bg-orange-50 text-orange-700', 'F' => 'bg-red-50 text-red-600'];
        $maxGrade = max(1, $report['grades']->max());
    @endphp
    <x-head :back="route('app.exams.show', $exam)">
        <form method="GET"><select name="section" class="input !w-auto" onchange="this.form.submit()"><option value="">{{ __('All sections') }}</option>@foreach ($sections as $s)<option value="{{ $s->id }}" @selected($sectionId == $s->id)>{{ $s->name }}</option>@endforeach</select></form>
        <button onclick="window.print()" class="btn-ghost">🖨️ {{ __('Print') }}</button>
        <a href="{{ route('app.exams.results', $exam) }}" class="btn-soft">🏆 {{ __('Result sheet') }}</a>
    </x-head>

    <div class="print-page space-y-5">
        <div class="hidden border-b pb-3 text-center print:block"><b>{{ config('school.name') }}</b><br>{{ __('Result report') }} — {{ $exam->t('name') }} — {{ $exam->schoolClass->t('name') }}</div>

        @if (! $report['students'])
            <x-empty icon="📊" :text="__('No marks have been entered yet.')" />
        @else
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <x-stat icon="🎓" tone="blue" :label="__('Students')" :value="n($report['students'])" />
                <x-stat icon="✅" tone="green" :label="__('Passed')" :value="n($report['passed']).' ('.n($report['passRate']).'%)'" />
                <x-stat icon="📉" tone="red" :label="__('Failed')" :value="n($report['failed'])" />
                <x-stat icon="📊" tone="yellow" :label="__('Class average')" :value="n($report['average']).'%'" />
            </div>
            @if ($report['highest'])
                <div class="card flex flex-wrap items-center justify-between gap-3 !border-green-200 !bg-green-50">
                    <div><div class="text-xs font-bold text-slate-500">🥇 {{ __('Top score') }}</div><div class="text-lg font-black">{{ $report['highest']['student']->t('name') }}</div></div>
                    <div class="text-right"><div class="text-2xl font-black">{{ $fmt($report['highest']['total']) }}<span class="text-sm font-bold text-slate-400">/{{ n($report['highest']['full']) }}</span></div><div class="text-xs font-bold text-slate-500">{{ __('Top GPA') }} {{ n(number_format($report['topGpa'], 2)) }}</div></div>
                </div>
            @endif

            <div class="grid gap-5 lg:grid-cols-3">
                <div class="card">
                    <h2 class="font-black">🏅 {{ __('Grade distribution') }}</h2>
                    <div class="mt-3 space-y-2">
                        @foreach ($report['grades'] as $grade => $count)
                            <div class="flex items-center gap-2 text-xs font-bold">
                                <span class="badge w-10 justify-center {{ $badge[$grade] }}">{{ $grade }}</span>
                                <div class="h-3 flex-1 rounded-full bg-slate-100"><div class="h-3 rounded-full {{ $grade === 'F' ? 'bg-red-400' : 'bg-brand' }}" style="width: {{ $count / $maxGrade * 100 }}%"></div></div>
                                <span class="w-6 text-right">{{ n($count) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="card !p-0 lg:col-span-2">
                    <h2 class="p-4 font-black">📚 {{ __('Subject analysis') }}</h2>
                    <div class="overflow-x-auto">
                        <table class="tbl text-xs">
                            <thead><tr><th>{{ __('Subject') }}</th><th class="text-center">{{ __('Average') }}</th><th class="text-center">{{ __('Highest') }}</th><th class="text-center">{{ __('Lowest') }}</th><th class="text-center">{{ __('Failed') }}</th><th class="text-center">{{ __('Pass rate') }}</th></tr></thead>
                            <tbody>
                                @foreach ($report['subjects'] as $row)
                                    <tr>
                                        <td class="whitespace-nowrap font-bold">{{ $row['subject']->subject->t('name') }} <span class="font-normal text-slate-400">({{ n($row['subject']->full_marks) }})</span></td>
                                        <td class="text-center">{{ $row['average'] !== null ? $fmt($row['average']) : '—' }}</td>
                                        <td class="text-center">{{ $row['highest'] !== null ? $fmt($row['highest']) : '—' }}</td>
                                        <td class="text-center">{{ $row['lowest'] !== null ? $fmt($row['lowest']) : '—' }}</td>
                                        <td class="text-center {{ $row['failed'] ? 'font-black text-red-500' : '' }}">{{ n($row['failed']) }}</td>
                                        <td class="text-center font-black">{{ n($row['passRate']) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card !p-0">
                <h2 class="p-4 font-black">🥇 {{ __('Merit list') }} <span class="text-xs font-bold text-slate-400">({{ __('by GPA, then total marks') }})</span></h2>
                <div class="overflow-x-auto">
                    <table class="tbl text-xs">
                        <thead><tr><th class="text-center">{{ __('Position') }}</th><th>{{ __('Roll') }}</th><th>{{ __('Student') }}</th><th class="text-center">{{ __('Total') }}</th><th class="text-center">%</th><th class="text-center">GPA</th><th class="text-center">{{ __('Grade') }}</th></tr></thead>
                        <tbody>
                            @foreach ($report['merit'] as $r)
                                <tr class="{{ $r['passed'] ? '' : 'bg-red-50/40' }}">
                                    <td class="text-center font-black">{{ n($r['rank']) }}<span class="font-normal text-slate-400">/{{ n($report['students']) }}</span></td>
                                    <td class="font-bold">{{ n($r['student']->roll ?? '—') }}</td>
                                    <td class="whitespace-nowrap font-bold">{{ $r['student']->t('name') }}</td>
                                    <td class="text-center font-black">{{ $fmt($r['total']) }}/{{ n($r['full']) }}</td>
                                    <td class="text-center">{{ n($r['percent']) }}</td>
                                    <td class="text-center font-black">{{ n(number_format($r['gpa'], 2)) }}</td>
                                    <td class="text-center"><span class="badge {{ $badge[$r['letter']] ?? '' }}">{{ $r['letter'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <p class="no-print text-xs text-slate-400">{{ __('Students with the same GPA and total share a position. Failed students are ranked after those who passed.') }}</p>
        @endif
    </div>
@endsection
