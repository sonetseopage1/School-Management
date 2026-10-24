@extends('layouts.print')
@section('title', __('Exam routine'))
@section('content')
    <div class="text-center">
        <h1 class="text-xl font-black uppercase">{{ $exam->t('name') }} — {{ n($exam->academic_year) }}</h1>
        <div class="text-sm font-bold">{{ $exam->schoolClass->t('name') }} · {{ __('Exam routine') }}</div>
        <div class="text-xs text-slate-500">{{ dfmt($exam->start_date) }} — {{ dfmt($exam->end_date) }}</div>
    </div>
    <table class="mt-5 w-full border-collapse text-sm">
        <thead><tr class="bg-slate-100 text-left text-xs uppercase">
            @foreach (['Date', 'Day', 'Subject', 'Time', 'Duration', 'Marks', 'Room'] as $h)<th class="border border-slate-300 px-3 py-2">{{ __($h) }}</th>@endforeach
        </tr></thead>
        <tbody>
        @foreach ($exam->examSubjects as $es)
            <tr>
                <td class="border border-slate-300 px-3 py-2">{{ dfmt($es->exam_date, 'd M Y') }}</td>
                <td class="border border-slate-300 px-3 py-2">{{ $es->exam_date ? dfmt($es->exam_date, 'l') : '' }}</td>
                <td class="border border-slate-300 px-3 py-2 font-bold">{{ $es->subject->t('name') }}</td>
                <td class="border border-slate-300 px-3 py-2">{{ $es->start_time ? \Carbon\Carbon::parse($es->start_time)->format('h:i A') : '—' }}</td>
                <td class="border border-slate-300 px-3 py-2">{{ n($es->duration) }} {{ __('min') }}</td>
                <td class="border border-slate-300 px-3 py-2">{{ n($es->full_marks) }}</td>
                <td class="border border-slate-300 px-3 py-2">{{ $es->room ?: '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div class="mt-16 flex justify-between text-xs"><div class="border-t border-slate-400 px-4 pt-1">{{ __('Class Teacher') }}</div><div class="border-t border-slate-400 px-4 pt-1">{{ __('Head Teacher') }}</div></div>
@endsection
