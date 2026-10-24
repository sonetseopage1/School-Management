@extends('layouts.app')
@section('title', __('Attendance'))
@section('content')
    @include('partials.child-switch')
    @if (! $student)
        <x-empty icon="🎒" :text="__('No student is linked to this account yet.')" />
    @else
        @php
            $first = $month->copy()->startOfMonth();
            $offset = $first->dayOfWeek; // Sunday = 0
            $colors = ['present' => 'bg-green-500 text-white', 'absent' => 'bg-red-500 text-white', 'late' => 'bg-yellow-400 text-white', 'leave' => 'bg-blue-500 text-white'];
            $prev = $month->copy()->subMonth()->format('Y-m'); $next = $month->copy()->addMonth()->format('Y-m');
        @endphp
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <x-stat icon="✅" tone="green" :label="__('Present')" :value="n($summary['present'])" />
            <x-stat icon="❌" tone="red" :label="__('Absent')" :value="n($summary['absent'])" />
            <x-stat icon="⏰" tone="yellow" :label="__('Late')" :value="n($summary['late'])" />
            <x-stat icon="📊" tone="blue" :label="__('This month')" :value="$summary['total'] ? n($summary['percent']).'%' : '—'" :sub="__('Overall').': '.n($overall['percent']).'%'" />
        </div>

        <div class="card mt-5 max-w-xl">
            <div class="mb-4 flex items-center justify-between">
                <a href="{{ route('app.my.attendance', ['student' => $student->id, 'month' => $prev]) }}" class="btn-ghost btn-sm">‹</a>
                <div class="font-black">{{ dfmt($month, 'F Y') }}</div>
                <a href="{{ route('app.my.attendance', ['student' => $student->id, 'month' => $next]) }}" class="btn-ghost btn-sm">›</a>
            </div>
            <div class="grid grid-cols-7 gap-1.5 text-center text-[11px] font-black text-slate-400">
                @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $d)<div>{{ __($d) }}</div>@endforeach
            </div>
            <div class="mt-1.5 grid grid-cols-7 gap-1.5">
                @for ($i = 0; $i < $offset; $i++)<div></div>@endfor
                @for ($d = 1; $d <= $month->daysInMonth; $d++)
                    @php $r = $records[$d] ?? null; @endphp
                    <div class="flex aspect-square items-center justify-center rounded-xl text-sm font-bold {{ $r ? $colors[$r->status] : 'bg-slate-50 text-slate-500' }}">{{ n($d) }}</div>
                @endfor
            </div>
            <div class="mt-4 flex flex-wrap gap-3 text-xs font-bold text-slate-500">
                <span><i class="mr-1 inline-block h-3 w-3 rounded bg-green-500"></i>{{ __('Present') }}</span>
                <span><i class="mr-1 inline-block h-3 w-3 rounded bg-red-500"></i>{{ __('Absent') }}</span>
                <span><i class="mr-1 inline-block h-3 w-3 rounded bg-yellow-400"></i>{{ __('Late') }}</span>
                <span><i class="mr-1 inline-block h-3 w-3 rounded bg-blue-500"></i>{{ __('Leave') }}</span>
            </div>
        </div>
    @endif
@endsection
