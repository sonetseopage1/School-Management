@extends('layouts.print')
@section('title', __('Report cards'))
@section('content')
    @php $size = $rows->count(); @endphp
    @foreach ($rows->sortBy(fn ($r) => $r['student']->roll ?? 9999) as $r)
        @include('exams.partials.card', ['row' => $r, 'student' => $r['student']->load(['schoolClass', 'section', 'guardian']), 'classSize' => $size])
        @unless ($loop->last)<hr class="my-8 border-dashed print:hidden">@endunless
    @endforeach
@endsection
