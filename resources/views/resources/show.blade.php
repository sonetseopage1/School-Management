@extends('layouts.app')
@section('title', $resource->title)
@section('content')
    @php
        $isAdmin = auth()->user()->hasRole('admin');
        $back = $isAdmin ? route('app.resources.manage') : route('app.resources.index');
    @endphp
    <x-head :title="$resource->title" :back="$back">
        @if ($isAdmin)
            <a href="{{ route('app.resources.share', $resource) }}" class="btn-soft">🔗 {{ __('Share') }}</a>
            <a href="{{ route('app.resources.edit', $resource) }}" class="btn-soft">✏️ {{ __('Edit') }}</a>
        @endif
    </x-head>

    <div class="card mb-4 flex flex-col gap-4 sm:flex-row">
        @if ($resource->coverUrl())
            <img src="{{ $resource->coverUrl() }}" class="h-40 w-40 shrink-0 rounded-2xl object-cover" alt="">
        @else
            <span class="flex h-40 w-40 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-6xl">{{ $resource->is_package ? '🎁' : '📚' }}</span>
        @endif
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap gap-1.5">
                @if ($resource->category)<span class="badge bg-purple-50 text-purple-600">{{ $resource->category->t('name') }}</span>@endif
                @if ($resource->schoolClass)<span class="badge bg-blue-50 text-brand">{{ $resource->schoolClass->t('name') }}</span>@endif
                @if ($resource->subject)<span class="badge bg-green-50 text-green-600">{{ $resource->subject->t('name') }}</span>@endif
                @if ($resource->is_package)<span class="badge bg-amber-50 text-amber-600">🎁 {{ __('Package') }}</span>@endif
                @unless ($resource->is_active)<span class="badge bg-slate-100 text-slate-500">{{ __('Hidden') }}</span>@endunless
            </div>
            @if ($resource->description)<p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $resource->description }}</p>@endif
            <div class="mt-3 flex flex-wrap gap-4 text-xs font-bold text-slate-400">
                <span>📅 {{ dfmt($resource->created_at) }}</span>
                @if ($resource->total_pages)<span>📄 {{ n($resource->total_pages) }} {{ __('pages') }}</span>@endif
                @unless ($resource->is_package)<span>💾 {{ $resource->humanSize() }}</span>@endunless
            </div>
            @if ($resource->demo_path)
                <a href="{{ media($resource->demo_path) }}" target="_blank" class="btn-ghost btn-sm mt-3">👁️ {{ __('View demo') }}</a>
            @endif
        </div>
    </div>

    @if ($resource->is_package)
        <div class="grid gap-4">
            @forelse ($items as $item)
                <section class="card">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-black">📚 {{ $item->title }}</h2>
                        @if ($item->category)<span class="badge bg-purple-50 text-purple-600">{{ $item->category->t('name') }}</span>@endif
                        @if ($item->demo_path)<a href="{{ media($item->demo_path) }}" target="_blank" class="badge bg-green-50 text-green-600">👁️ {{ __('Demo') }}</a>@endif
                    </div>
                    @if ($item->description)<p class="mt-1 text-sm text-slate-500">{{ $item->description }}</p>@endif
                    @include('resources._files', ['owner' => $item, 'zipEntries' => []])
                </section>
            @empty
                <x-empty icon="🎁" :text="__('This package is empty.')" />
            @endforelse
        </div>
    @else
        <section class="card">
            <h2 class="font-black">📎 {{ __('Files') }}</h2>
            @include('resources._files', ['owner' => $resource, 'zipEntries' => $zipEntries])
        </section>
    @endif
@endsection
