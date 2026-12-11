@extends('layouts.app')
@section('title', __('Exams'))
@section('content')
    <x-head :title="__('Exams')">
        <a href="{{ route('app.papers.index') }}" class="btn-ghost">📄 {{ __('Question papers') }}</a>
        <a href="{{ route('app.exams.create') }}" class="btn-primary">➕ {{ __('New exam') }}</a>
    </x-head>

    <form method="GET" class="mb-4"><select name="class" class="input" onchange="this.form.submit()"><option value="">{{ __('All classes') }}</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected(request('class') == $c->id)>{{ $c->t('name') }}</option>@endforeach</select></form>

    @php
        $stageStyle = ['setup' => 'bg-slate-100 text-slate-600', 'marking' => 'bg-yellow-50 text-yellow-700', 'ready' => 'bg-blue-50 text-brand', 'published' => 'bg-green-50 text-green-600'];
        $stageLabel = ['setup' => __('Setup'), 'marking' => __('Marks in progress'), 'ready' => __('Ready to publish'), 'published' => __('Published')];
    @endphp

    @forelse ($groups as $class)
        <section class="mb-8">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 class="text-xl font-black">🎓 {{ $class->t('name') }}</h2>
                <span class="badge bg-slate-100 text-slate-600">{{ __('Exams') }}: {{ n($exams[$class->id]->count()) }}</span>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($exams[$class->id] as $e)
                    @php
                        $progress = $e->marksProgress();
                        $stage = $e->stage($progress);
                    @endphp
                    <a href="{{ route('app.exams.show', $e) }}" class="card transition hover:-translate-y-0.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0"><div class="truncate text-lg font-black">{{ $e->t('name') }}</div><div class="text-sm text-slate-500">{{ n($e->academic_year) }}</div></div>
                            <span class="badge shrink-0 {{ $stageStyle[$stage] }}">{{ $stageLabel[$stage] }}</span>
                        </div>
                        <div class="mt-3 text-xs text-slate-400">📅 {{ dfmt($e->start_date) }} → {{ dfmt($e->end_date) }} · 📚 {{ n($e->exam_subjects_count) }} {{ __('subjects') }}</div>
                        @if ($progress['total'])
                            <div class="mt-3 flex items-center justify-between text-xs font-bold text-slate-500"><span>✍️ {{ __('Marks entered') }}</span><span>{{ n($progress['percent']) }}%</span></div>
                            <div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full {{ $progress['percent'] === 100 ? 'bg-green-500' : 'bg-yellow-400' }}" style="width: {{ $progress['percent'] }}%"></div></div>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>
    @empty
        <x-empty icon="📝" :text="__('No exams yet.')" />
    @endforelse
@endsection
