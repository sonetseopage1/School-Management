@extends('layouts.app')
@section('title', __('Attendance report'))
@section('content')
    <x-head :title="__('Monthly attendance report')" :back="route('app.attendance.index', request()->only('class', 'section'))">
        <button onclick="window.print()" class="btn-ghost">🖨️ {{ __('Print') }}</button>
    </x-head>
    <form method="GET" class="card no-print mb-4 space-y-3 !p-4">
        <x-class-section :classes="$classes" :class-id="$classId" :section-id="$sectionId" :submit="true" />
        <x-field name="month" type="month" :label="__('Month')" :value="$month->format('Y-m')" onchange="this.form.submit()" />
    </form>

    @if (! $classId)
        <x-empty icon="📊" :text="__('Select a class to see the report.')" />
    @else
        @php
            $days = $month->daysInMonth;
            $colors = ['present' => 'bg-green-500 text-white', 'absent' => 'bg-red-500 text-white', 'late' => 'bg-yellow-400 text-white', 'leave' => 'bg-blue-500 text-white'];
            $letters = ['present' => 'P', 'absent' => 'A', 'late' => 'L', 'leave' => 'Lv'];
        @endphp
        <div class="card print-page !p-0">
            <div class="border-b border-slate-100 p-4 font-black">{{ dfmt($month, 'F Y') }}</div>
            <div class="overflow-x-auto">
                <table class="tbl text-xs">
                    <thead><tr>
                        <th class="sticky left-0 bg-slate-50">{{ __('Student') }}</th>
                        @for ($d = 1; $d <= $days; $d++)<th class="px-1 text-center">{{ n($d) }}</th>@endfor
                        <th class="text-center">P</th><th class="text-center">A</th><th class="text-center">%</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($students as $s)
                        @php $row = $grid[$s->id] ?? []; $vals = array_count_values($row); $p = ($vals['present'] ?? 0) + ($vals['late'] ?? 0); @endphp
                        <tr>
                            <td class="sticky left-0 whitespace-nowrap bg-white font-bold">{{ n($s->roll ?? '') }} {{ $s->t('name') }}</td>
                            @for ($d = 1; $d <= $days; $d++)
                                <td class="px-0.5 py-1 text-center">@if (isset($row[$d]))<span class="inline-flex h-6 w-6 items-center justify-center rounded-md text-[10px] font-black {{ $colors[$row[$d]] }}">{{ $letters[$row[$d]] }}</span>@endif</td>
                            @endfor
                            <td class="text-center font-black text-green-600">{{ n($p) }}</td>
                            <td class="text-center font-black text-red-500">{{ n($vals['absent'] ?? 0) }}</td>
                            <td class="text-center font-black">{{ count($row) ? n(round($p / count($row) * 100)).'%' : '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
