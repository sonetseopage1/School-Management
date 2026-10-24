@extends('layouts.app')
@section('title', __('Question Bank'))
@section('content')
    <x-head :title="__('Question bank')">
        <a href="{{ route('app.papers.generate') }}" class="btn-ghost">⚡ {{ __('Generate paper') }}</a>
        <a href="{{ route('app.questions.create', request()->only('class', 'subject')) }}" class="btn-primary">➕ {{ __('Add question') }}</a>
    </x-head>

    <form method="GET" class="card mb-4 grid gap-3 !p-4 sm:grid-cols-4">
        <select name="class" class="input" onchange="this.form.submit()"><option value="">{{ __('All classes') }}</option>@foreach ($classes as $c)<option value="{{ $c->id }}" @selected(request('class') == $c->id)>{{ $c->t('name') }}</option>@endforeach</select>
        <select name="subject" class="input" onchange="this.form.submit()"><option value="">{{ __('All subjects') }}</option>@foreach ($subjects->when(request('class'), fn ($s) => $s->where('school_class_id', (int) request('class'))) as $s)<option value="{{ $s->id }}" @selected(request('subject') == $s->id)>{{ $s->t('name') }} @unless (request('class'))({{ $s->schoolClass->t('name') }})@endunless</option>@endforeach</select>
        <select name="type" class="input" onchange="this.form.submit()"><option value="">{{ __('All types') }}</option>@foreach (['mcq', 'fill', 'short', 'broad'] as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ __('type.'.$t) }}</option>@endforeach</select>
        <input name="q" value="{{ request('q') }}" class="input" placeholder="🔍 {{ __('Search') }}">
    </form>

    <div class="space-y-3">
        @forelse ($questions as $q)
            <div class="card !p-4">
                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                    <span class="badge bg-blue-50 text-brand">{{ __('type.'.$q->type) }}</span>
                    <span class="badge {{ ['easy' => 'bg-green-50 text-green-600', 'medium' => 'bg-yellow-50 text-yellow-700', 'hard' => 'bg-red-50 text-red-500'][$q->difficulty] }}">{{ __(ucfirst($q->difficulty)) }}</span>
                    <span class="badge bg-slate-100 text-slate-600">{{ n($q->marks) }} {{ __('marks') }}</span>
                    <span class="text-slate-400">{{ $q->schoolClass->t('name') }} · {{ $q->subject->t('name') }} @if ($q->chapter)· {{ $q->chapter }}@endif</span>
                </div>
                <p class="mt-2 font-bold">{{ $q->text }}</p>
                @if ($q->type === 'mcq')
                    <div class="mt-1 grid gap-x-4 text-sm text-slate-600 sm:grid-cols-2">
                        @foreach (['a', 'b', 'c', 'd'] as $o)<div class="{{ strtolower((string) $q->answer) === $o ? 'font-black text-green-600' : '' }}">({{ $o }}) {{ $q->{'option_'.$o} }}</div>@endforeach
                    </div>
                @elseif ($q->answer)
                    <p class="mt-1 text-sm text-green-700">✔ {{ \Illuminate\Support\Str::limit($q->answer, 140) }}</p>
                @endif
                <div class="mt-3 flex gap-2">
                    <a href="{{ route('app.questions.edit', $q) }}" class="btn-soft btn-sm">✏️ {{ __('Edit') }}</a>
                    <form method="POST" action="{{ route('app.questions.destroy', $q) }}" data-confirm="{{ __('Delete?') }}">@csrf @method('DELETE')<button class="btn-danger btn-sm">🗑️</button></form>
                </div>
            </div>
        @empty
            <x-empty icon="❓" :text="__('No questions found.')" />
        @endforelse
    </div>
    <div class="mt-5">{{ $questions->links() }}</div>
@endsection
