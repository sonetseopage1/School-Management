@extends('layouts.app')
@section('title', __('Study Resources'))
@section('content')
    <x-head :title="__('Study Resources')" :sub="auth()->user()->hasRole('admin') ? null : __('Notes and materials shared with you.')">
        @if (auth()->user()->hasRole('admin'))<a href="{{ route('app.resources.manage') }}" class="btn-primary">🛠️ {{ __('Manage') }}</a>@endif
    </x-head>
    @include('partials.child-switch')

    <form method="GET" class="mb-4 grid gap-2 sm:grid-cols-[1fr_14rem_auto]">
        @if ($student)<input type="hidden" name="student" value="{{ $student->id }}">@endif
        <input name="q" value="{{ request('q') }}" class="input" placeholder="🔍 {{ __('Search title') }}">
        <select name="category" class="input">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((string) request('category') === (string) $c->id)>{{ $c->t('name') }}</option>@endforeach
        </select>
        <button class="btn-soft">{{ __('Filter') }}</button>
    </form>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($resources as $r)
            <a href="{{ route('app.resources.show', ['resource' => $r] + ($student ? ['student' => $student->id] : [])) }}" class="card flex gap-3 !p-4 transition hover:border-brand hover:shadow-md">
                @if ($r->coverUrl())
                    <img src="{{ $r->coverUrl() }}" class="h-20 w-20 shrink-0 rounded-2xl object-cover" alt="">
                @else
                    <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-4xl">{{ $r->is_package ? '🎁' : '📚' }}</span>
                @endif
                <div class="min-w-0 flex-1">
                    <div class="font-black leading-snug">{{ $r->title }}</div>
                    <div class="mt-1.5 flex flex-wrap gap-1">
                        @if ($r->category)<span class="badge bg-purple-50 text-purple-600">{{ $r->category->t('name') }}</span>@endif
                        @if ($r->subject)<span class="badge bg-blue-50 text-brand">{{ $r->subject->t('name') }}</span>@endif
                        @if ($r->is_package)
                            <span class="badge bg-amber-50 text-amber-600">🎁 {{ n($r->items_count) }} {{ __('resources') }}</span>
                        @else
                            <span class="badge bg-slate-100 text-slate-500">📎 {{ n($r->files_count) }} · {{ $r->humanSize() }}</span>
                        @endif
                        @unless ($r->is_active)<span class="badge bg-slate-100 text-slate-500">{{ __('Hidden') }}</span>@endunless
                    </div>
                    <div class="mt-1 text-xs text-slate-400">{{ dfmt($r->created_at) }}</div>
                </div>
            </a>
        @empty
            <div class="col-span-full"><x-empty icon="📚" :text="__('Nothing has been shared with you yet.')" /></div>
        @endforelse
    </div>
    <div class="mt-5">{{ $resources->links() }}</div>
@endsection
