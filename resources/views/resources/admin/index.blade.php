@extends('layouts.app')
@section('title', __('Study Resources'))
@section('content')
    <x-head :title="__('Study Resources')" :sub="__('Share notes, suggestions and question banks with classes, students and teachers.')">
        <a href="{{ route('app.resources.categories') }}" class="btn-ghost">🗂️ {{ __('Categories') }}</a>
        <a href="{{ route('app.resources.create') }}" class="btn-primary">➕ {{ __('Add resource') }}</a>
    </x-head>

    <form method="GET" class="mb-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-[1fr_12rem_12rem_10rem_auto]">
        <input name="q" value="{{ request('q') }}" class="input" placeholder="🔍 {{ __('Search title') }}">
        <select name="category" class="input">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((string) request('category') === (string) $c->id)>{{ $c->t('name') }}</option>@endforeach
        </select>
        <select name="class" class="input">
            <option value="">{{ __('All classes') }}</option>
            @foreach ($classes as $c)<option value="{{ $c->id }}" @selected((string) request('class') === (string) $c->id)>{{ $c->t('name') }}</option>@endforeach
        </select>
        <select name="type" class="input">
            <option value="">{{ __('Files & packages') }}</option>
            <option value="file" @selected(request('type') === 'file')>{{ __('Files only') }}</option>
            <option value="package" @selected(request('type') === 'package')>{{ __('Packages only') }}</option>
        </select>
        <button class="btn-soft">{{ __('Filter') }}</button>
    </form>

    <div class="card overflow-x-auto !p-0">
        <table class="tbl">
            <thead>
                <tr>
                    <th>{{ __('Resource') }}</th>
                    <th>{{ __('Category') }}</th>
                    <th>{{ __('Class') }}</th>
                    <th>{{ __('Files') }}</th>
                    <th>{{ __('Shared with') }}</th>
                    <th>{{ __('Downloads') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($resources as $r)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                @if ($r->coverUrl())
                                    <img src="{{ $r->coverUrl() }}" class="h-12 w-12 shrink-0 rounded-xl object-cover" alt="">
                                @else
                                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-2xl">{{ $r->is_package ? '🎁' : '📚' }}</span>
                                @endif
                                <div class="min-w-0">
                                    <a href="{{ route('app.resources.show', $r) }}" class="font-black hover:text-brand hover:underline">{{ $r->title }}</a>
                                    <div class="mt-0.5 flex flex-wrap gap-1">
                                        <span class="badge bg-slate-100 text-slate-500"><x-icon name="🏢" /> {{ $r->branch?->t('name') ?? __('Head office') }}</span>
                                        @if ($r->is_package)<span class="badge bg-amber-50 text-amber-600">🎁 {{ __('Package') }} · {{ n($r->items_count) }}</span>@endif
                                        @unless ($r->is_active)<span class="badge bg-slate-100 text-slate-500">{{ __('Hidden') }}</span>@endunless
                                        @if ($r->demo_path)<a href="{{ media($r->demo_path) }}" target="_blank" class="badge bg-green-50 text-green-600">👁️ {{ __('Demo') }}</a>@endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $r->category?->t('name') ?? '—' }}</td>
                        <td>{{ $r->schoolClass?->t('name') ?? '—' }}@if ($r->subject)<div class="text-xs text-slate-400">{{ $r->subject->t('name') }}</div>@endif</td>
                        <td class="whitespace-nowrap">{{ $r->is_package ? '—' : n($r->files_count).' · '.$r->humanSize() }}</td>
                        <td>
                            <a href="{{ route('app.resources.share', $r) }}" class="badge whitespace-nowrap {{ $r->shares_count ? 'bg-blue-50 text-brand' : 'bg-red-50 text-red-500' }}">
                                {{ $r->shares_count ? __('Shared').' · '.n($r->shares_count) : __('Not shared yet') }}
                            </a>
                        </td>
                        <td>{{ n($r->downloads) }}</td>
                        <td>
                            <div class="flex items-stretch justify-end gap-1 whitespace-nowrap">
                                <a href="{{ route('app.resources.show', $r) }}" class="btn-soft btn-sm">👁️ {{ __('View') }}</a>
                                <a href="{{ route('app.resources.share', $r) }}" class="btn-soft btn-sm">🔗 {{ __('Share') }}</a>
                                @if ($r->isEditableBy(auth()->user()))
                                    <a href="{{ route('app.resources.edit', $r) }}" class="btn-soft btn-sm">✏️</a>
                                    <form method="POST" action="{{ route('app.resources.destroy', $r) }}" data-confirm="{{ __('Delete this resource and its files?') }}" class="flex">@csrf @method('DELETE')<button class="btn-danger btn-sm">🗑️</button></form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty icon="📚" :text="__('No resources yet.')" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $resources->links() }}</div>
@endsection
