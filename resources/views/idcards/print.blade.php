@extends('layouts.print')
@section('title', __('ID Cards'))
@section('noletterhead', '1')
@section('content')
    @php
        $bn = app()->getLocale() === 'bn';
        $school = $bn ? config('school.name_bn') : config('school.name');
        $themes = [['#4667F5', '#7C5CFA'], ['#10B981', '#0EA5E9'], ['#F97316', '#EC4899'], ['#8B5CF6', '#4667F5']];
    @endphp
    <style>
        .idc { width: 232px; height: 366px; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        @media print { .idc-grid { grid-template-columns: repeat(2, 232px) !important; gap: 14px 18px !important; } }
    </style>
    <div class="idc-grid grid justify-center gap-8 sm:grid-cols-2 sm:gap-x-4 lg:grid-cols-[repeat(2,max-content)]">
        @foreach ($students as $s)
            @php [$c1, $c2] = $themes[$s->school_class_id % 4]; @endphp

            {{-- FRONT --}}
            <div class="idc relative mx-auto flex flex-col overflow-hidden rounded-[22px] border border-slate-200 bg-white shadow-lg break-inside-avoid">
                <div class="relative px-4 pb-20 pt-4 text-center text-white" style="background: linear-gradient(135deg, {{ $c1 }}, {{ $c2 }});">
                    <svg class="absolute -right-6 -top-6 h-24 w-24 opacity-20" viewBox="0 0 100 100"><circle cx="50" cy="50" r="48" fill="none" stroke="#fff" stroke-width="10"/></svg>
                    <svg class="absolute -left-8 top-10 h-20 w-20 opacity-15" viewBox="0 0 100 100"><circle cx="50" cy="50" r="50" fill="#fff"/></svg>
                    <div class="relative flex items-center justify-center gap-2">
                        <x-school-logo class="h-8 w-8 rounded-lg bg-white p-0.5"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 text-lg">🎓</span></x-school-logo>
                        <div class="text-left leading-tight"><div class="text-[13px] font-black">{{ $school }}</div><div class="text-[8px] font-bold uppercase tracking-[.18em] text-white/80">{{ __('Student ID Card') }}</div></div>
                    </div>
                </div>
                {{-- curved edge --}}
                <svg class="-mt-5 block h-5 w-full" viewBox="0 0 232 24" preserveAspectRatio="none"><path d="M0 24 Q116 -6 232 24 Z" fill="#fff"/></svg>

                <div class="relative -mt-[52px] flex justify-center">
                    <div class="h-[112px] w-[112px] rounded-full p-[4px] shadow-lg" style="background: linear-gradient(135deg, #FFD75E, {{ $c2 }});">
                        <img src="{{ $s->photoUrl() }}" class="h-full w-full rounded-full border-[3px] border-white bg-white object-cover" style="object-position: center 20%;" alt="">
                    </div>
                </div>

                <div class="px-4 pt-2 text-center">
                    <div class="text-[16px] font-black leading-tight text-ink">{{ $s->t('name') }}</div>
                    <div class="mt-1.5 inline-block rounded-full px-3 py-0.5 text-[10px] font-black text-ink" style="background:#FFD75E">{{ $s->schoolClass->t('name') }}{{ $s->section ? ' · '.$s->section->name : '' }}</div>
                </div>

                <div class="mx-4 mt-3 grid grid-cols-2 gap-x-3 gap-y-1.5 rounded-2xl bg-slate-50 p-2.5 text-left">
                    <div><div class="text-[7px] font-bold uppercase tracking-wider text-slate-400">ID</div><div class="text-[10.5px] font-black text-ink">{{ $s->student_code }}</div></div>
                    <div><div class="text-[7px] font-bold uppercase tracking-wider text-slate-400">{{ __('Roll') }}</div><div class="text-[10.5px] font-black text-ink">{{ n($s->roll ?? '—') }}</div></div>
                    <div><div class="text-[7px] font-bold uppercase tracking-wider text-slate-400">{{ __('Blood') }}</div><div class="text-[10.5px] font-black text-red-600">{{ $s->blood_group ?: '—' }}</div></div>
                    <div><div class="text-[7px] font-bold uppercase tracking-wider text-slate-400">{{ __('Session') }}</div><div class="text-[10.5px] font-black text-ink">{{ n(config('school.academic_year')) }}</div></div>
                </div>

                <div class="mt-auto h-2.5" style="background: linear-gradient(90deg, #FFD75E, {{ $c1 }}, {{ $c2 }});"></div>
            </div>

            {{-- BACK --}}
            <div class="idc relative mx-auto flex flex-col overflow-hidden rounded-[22px] border border-slate-200 bg-white shadow-lg break-inside-avoid">
                <div class="h-2.5" style="background: linear-gradient(90deg, {{ $c2 }}, {{ $c1 }}, #FFD75E);"></div>
                <div class="flex flex-col items-center px-4 pt-4">
                    <div class="rounded-2xl border-2 border-slate-100 p-2"><div class="h-[104px] w-[104px] [&_svg]:h-full [&_svg]:w-full">{!! $qr($s) !!}</div></div>
                    <div class="mt-1 text-[8px] font-bold uppercase tracking-wider text-slate-400">{{ __('Scan to verify') }}</div>
                </div>
                <div class="mx-4 mt-3 rounded-2xl p-2.5 text-left text-[9.5px] leading-snug" style="background: {{ $c1 }}12;">
                    <div class="text-[7.5px] font-black uppercase tracking-wider" style="color: {{ $c1 }}">{{ __('Guardian contact') }}</div>
                    <div class="mt-0.5 font-black text-ink">{{ $s->guardian?->displayName() ?? '—' }}</div>
                    <div class="font-bold text-slate-600">📞 {{ $s->guardian?->phone ?? '—' }}</div>
                </div>
                <div class="mx-4 mt-2.5 text-center text-[8.5px] leading-snug text-slate-500">
                    <div class="font-bold text-slate-600">{{ __('Return to school if found') }}</div>
                    {{ $bn ? config('school.address_bn') : config('school.address') }}<br>📞 {{ config('school.phone') }}
                </div>
                <div class="mt-auto px-6 pb-4 text-center">
                    <div class="border-t border-slate-400 pt-1 text-[8.5px] font-black text-ink">{{ __('Head Teacher') }}</div>
                </div>
                <div class="px-4 pb-2.5 text-center text-[7.5px] font-bold uppercase tracking-[.2em] text-slate-300">{{ $school }}</div>
            </div>
        @endforeach
    </div>
@endsection
