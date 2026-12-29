@extends('layouts.app')
@section('title', __('Branches'))
@section('content')
    <x-head :title="__('Branches')" :sub="__('Every branch keeps its own classes, students, teachers and fees. You can see and manage all of them.')">
        <a href="{{ route('app.branches.create') }}" class="btn-primary">➕ {{ __('Add branch') }}</a>
    </x-head>

    <div class="grid gap-4 lg:grid-cols-2">
        @foreach ($branches as $b)
            <div class="card">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-black"><x-icon name="🏢" /> {{ $b->t('name') }}</h2>
                            <span class="badge bg-slate-100 text-slate-500">{{ $b->code }}</span>
                            @unless ($b->is_active)<span class="badge bg-red-50 text-red-500">{{ __('Inactive') }}</span>@endunless
                        </div>
                        <div class="mt-1 text-sm text-slate-500">{{ $b->address ?: '—' }}@if ($b->phone) · {{ $b->phone }}@endif</div>
                    </div>
                    <div class="flex gap-1">
                        <form method="POST" action="{{ route('app.branches.switch') }}">@csrf<input type="hidden" name="branch" value="{{ $b->id }}"><button class="btn-soft btn-sm">👁️ {{ __('Open this branch') }}</button></form>
                        <a href="{{ route('app.branches.edit', $b) }}" class="btn-soft btn-sm">✏️</a>
                        <form method="POST" action="{{ route('app.branches.destroy', $b) }}" data-confirm="{{ __('Delete this branch?') }}" class="flex">@csrf @method('DELETE')<button class="btn-danger btn-sm">🗑️</button></form>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-2xl bg-slate-50 p-3"><div class="text-xl font-black">{{ n($students[$b->id] ?? 0) }}</div><div class="text-xs font-bold text-slate-500">{{ __('Students') }}</div></div>
                    <div class="rounded-2xl bg-slate-50 p-3"><div class="text-xl font-black">{{ n($staff[$b->id] ?? 0) }}</div><div class="text-xs font-bold text-slate-500">{{ __('Teachers & staff') }}</div></div>
                    <div class="rounded-2xl bg-slate-50 p-3"><div class="text-xl font-black">{{ n($classes[$b->id] ?? 0) }}</div><div class="text-xs font-bold text-slate-500">{{ __('Classes') }}</div></div>
                </div>

                <div class="mt-4 border-t border-slate-100 pt-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-black">👤 {{ __('Branch managers') }}</h3>
                        <a href="{{ route('app.users.create', ['role' => 'branch_manager', 'branch' => $b->id]) }}" class="text-xs font-extrabold text-brand">+ {{ __('Add manager') }}</a>
                    </div>
                    <ul class="mt-2 grid gap-1.5">
                        @forelse ($b->managers as $m)
                            <li class="flex items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2 text-sm">
                                <span class="min-w-0 truncate font-bold">{{ $m->displayName() }} <span class="text-xs font-normal text-slate-400">{{ $m->email ?: $m->phone }}</span></span>
                                <a href="{{ route('app.users.edit', $m) }}" class="text-xs font-extrabold text-brand">✏️</a>
                            </li>
                        @empty
                            <li class="text-sm text-slate-400">{{ __('No manager yet.') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endforeach
    </div>
@endsection
