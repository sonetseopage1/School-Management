@extends('layouts.app')
@section('title', __('Exams'))
@section('content')
    <x-head :title="__('Exams')">
        <a href="{{ route('app.papers.index') }}" class="btn-ghost">📄 {{ __('Question papers') }}</a>
        <a href="{{ route('app.exams.create') }}" class="btn-primary">➕ {{ __('New exam') }}</a>
    </x-head>

    <form method="GET" class="mb-4"><select name="class" class="input" onchange="this.form.submit()"><option value="">{{ __('All classes') }}</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected(request('class') == $c->id)>{{ $c->t('name') }}</option>@endforeach</select></form>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($exams as $e)
            <a href="{{ route('app.exams.show', $e) }}" class="card transition hover:-translate-y-0.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0"><div class="truncate text-lg font-black">{{ $e->t('name') }}</div><div class="text-sm text-slate-500">{{ $e->schoolClass->t('name') }} · {{ n($e->academic_year) }}</div></div>
                    <span class="badge shrink-0 {{ $e->is_published ? 'bg-green-50 text-green-600' : 'bg-yellow-50 text-yellow-700' }}">{{ $e->is_published ? __('Published') : __('Draft') }}</span>
                </div>
                <div class="mt-3 text-xs text-slate-400">📅 {{ dfmt($e->start_date) }} → {{ dfmt($e->end_date) }} · 📚 {{ n($e->exam_subjects_count) }} {{ __('subjects') }}</div>
            </a>
        @empty
            <div class="col-span-full"><x-empty icon="📝" :text="__('No exams yet.')" /></div>
        @endforelse
    </div>
    <div class="mt-5">{{ $exams->links() }}</div>
@endsection
