@extends('layouts.print')
@section('title', __('Report card'))
@section('content')
    @include('exams.partials.card', ['row' => $row, 'classSize' => $classSize])
@endsection
