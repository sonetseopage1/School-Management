@extends('layouts.app')
@section('title', __('Students'))
@section('content')
    <x-head :title="__('Students')" :sub="n($students->total()).' '.__('students')">
        @if (auth()->user()->hasRole('admin'))
            <a href="{{ route('app.students.create') }}" class="btn-primary">➕ {{ __('Add student') }}</a>
        @endif
        <a href="{{ route('app.idcards.index', request()->only('class', 'section')) }}" class="btn-ghost"><x-icon name="🪪" /> {{ __('ID Cards') }}</a>
    </x-head>

    <form method="GET" class="card mb-4 space-y-3 !p-4">
        <x-class-section :classes="$classes" :class-id="request('class')" :section-id="request('section')" :submit="true" />
        <div class="flex gap-2">
            <input name="q" value="{{ request('q') }}" class="input" placeholder="🔍 {{ __('Search name or ID') }}">
            <select name="status" class="input w-36" onchange="this.form.submit()">
                @foreach (['active', 'passed', 'left'] as $st)<option value="{{ $st }}" @selected(request('status', 'active') === $st)>{{ __(ucfirst($st)) }}</option>@endforeach
            </select>
            <button class="btn-soft">{{ __('Search') }}</button>
        </div>
    </form>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($students as $s)
            <a href="{{ route('app.students.show', $s) }}" class="card flex items-center gap-3 !p-4 transition hover:-translate-y-0.5">
                <img src="{{ $s->photoUrl() }}" class="h-14 w-14 shrink-0 rounded-2xl object-cover" alt="">
                <div class="min-w-0 flex-1">
                    <div class="truncate font-black">{{ $s->t('name') }}</div>
                    <div class="text-xs text-slate-500">{{ $s->classLabel() }} @if ($s->roll)· {{ __('Roll') }} {{ n($s->roll) }}@endif</div>
                    <div class="truncate text-[11px] text-slate-400">{{ $s->student_code }} @if ($s->guardian)· 👨‍👩‍👧 {{ $s->guardian->displayName() }}@endif</div>
                </div>
                <span class="text-slate-300">›</span>
            </a>
        @empty
            <div class="col-span-full"><x-empty icon="🎓" :text="__('No students found.')" /></div>
        @endforelse
    </div>
    <div class="mt-5">{{ $students->links() }}</div>
@endsection
