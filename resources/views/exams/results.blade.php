@extends('layouts.app')
@section('title', __('Result sheet'))
@section('subtitle', $exam->t('name').' · '.$exam->schoolClass->t('name'))
@section('content')
    <x-head :back="route('app.exams.show', $exam)">
        <form method="GET"><select name="section" class="input !w-auto" onchange="this.form.submit()"><option value="">{{ __('All sections') }}</option>@foreach ($sections as $s)<option value="{{ $s->id }}" @selected($sectionId == $s->id)>{{ $s->name }}</option>@endforeach</select></form>
        <button onclick="window.print()" class="btn-ghost">🖨️ {{ __('Print') }}</button>
        <a href="{{ route('app.exams.reportcards', [$exam, 'section' => $sectionId]) }}" target="_blank" class="btn-soft">🧾 {{ __('Report cards') }}</a>
    </x-head>

    @php
        $pass = $rows->where('passed', true)->count();
        $badge = ['A+' => 'bg-green-100 text-green-700', 'A' => 'bg-green-50 text-green-600', 'A-' => 'bg-lime-50 text-lime-700', 'B' => 'bg-blue-50 text-blue-600', 'C' => 'bg-yellow-50 text-yellow-700', 'D' => 'bg-orange-50 text-orange-600', 'F' => 'bg-red-50 text-red-600'];
    @endphp
    <div class="no-print mb-4 grid grid-cols-3 gap-3">
        <x-stat icon="🎓" tone="blue" :label="__('Students')" :value="n($rows->count())" />
        <x-stat icon="✅" tone="green" :label="__('Passed')" :value="n($pass)" />
        <x-stat icon="📉" tone="red" :label="__('Failed')" :value="n($rows->count() - $pass)" />
    </div>

    <div class="card print-page !p-0">
        <div class="hidden border-b p-4 text-center print:block"><b>{{ config('school.name') }}</b><br>{{ $exam->t('name') }} — {{ $exam->schoolClass->t('name') }}</div>
        <div class="overflow-x-auto">
            <table class="tbl text-xs">
                <thead><tr>
                    <th>#</th><th>{{ __('Roll') }}</th><th>{{ __('Student') }}</th>
                    @foreach ($subjects as $es)<th class="text-center">{{ $es->subject->t('name') }}<br><span class="font-normal normal-case">({{ n($es->full_marks) }})</span></th>@endforeach
                    <th class="text-center">{{ __('Total') }}</th><th class="text-center">GPA</th><th class="text-center">{{ __('Grade') }}</th><th class="text-center">{{ __('Merit') }}</th>
                </tr></thead>
                <tbody>
                @foreach ($rows->sortBy(fn ($r) => $r['student']->roll ?? 9999) as $i => $r)
                    <tr class="{{ $r['passed'] ? '' : 'bg-red-50/40' }}">
                        <td class="text-slate-400">{{ n($loop->iteration) }}</td>
                        <td class="font-bold">{{ n($r['student']->roll ?? '—') }}</td>
                        <td class="whitespace-nowrap font-bold">{{ $r['student']->t('name') }}</td>
                        @foreach ($subjects as $es)
                            @php $l = $r['lines'][$es->subject_id]; @endphp
                            <td class="text-center {{ $l['letter'] === 'F' || $l['letter'] === 'AB' ? 'font-black text-red-500' : '' }}">{{ $l['marks'] !== null ? n(rtrim(rtrim(number_format($l['marks'], 2), '0'), '.')) : ($l['absent'] ? 'AB' : '—') }}<div class="text-[10px] text-slate-400">{{ $l['letter'] }}</div></td>
                        @endforeach
                        <td class="text-center font-black">{{ n(rtrim(rtrim(number_format($r['total'], 2), '0'), '.')) }}</td>
                        <td class="text-center font-black">{{ n(number_format($r['gpa'], 2)) }}</td>
                        <td class="text-center"><span class="badge {{ $badge[$r['letter']] ?? '' }}">{{ $r['letter'] }}</span></td>
                        <td class="text-center font-black">{{ $r['position'] ? n($r['position']) : '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <p class="no-print mt-3 text-xs text-slate-400">GPA 5.0: A+ ≥80 · A ≥70 · A- ≥60 · B ≥50 · C ≥40 · D ≥33 · F &lt;33. {{ __('Failing any subject means GPA 0.') }}</p>
@endsection
