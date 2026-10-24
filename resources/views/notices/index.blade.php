@extends('layouts.app')
@section('title', __('Notices'))
@section('content')
    <x-head :title="__('Notices & announcements')">
        @if (auth()->user()->hasRole('admin', 'teacher', 'accounts'))
            <a href="{{ route('app.notices.create') }}" class="btn-primary">➕ {{ auth()->user()->hasRole('teacher') ? __('Send notification') : __('New notice') }}</a>
        @endif
    </x-head>

    <div class="space-y-3">
        @forelse ($notices as $notice)
            <a href="{{ route('app.notices.show', $notice) }}" class="card flex gap-4 !p-4 transition hover:-translate-y-0.5">
                <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-2xl {{ $notice->is_important ? 'bg-red-50 text-red-500' : 'bg-blue-50 text-brand' }}">
                    <span class="text-xl font-black leading-none">{{ n($notice->published_at->format('d')) }}</span>
                    <span class="text-[9px] font-black uppercase">{{ dfmt($notice->published_at, 'M') }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($notice->is_important)<span class="badge bg-red-50 text-red-500">{{ __('Important') }}</span>@endif
                        @if ($notice->is_public)<span class="badge bg-green-50 text-green-600">🌐 {{ __('Public') }}</span>@endif
                        <span class="badge bg-slate-100 text-slate-500">{{ $notice->audience === 'class' ? $notice->schoolClass?->t('name') : __(ucfirst($notice->audience)) }}</span>
                    </div>
                    <div class="mt-1 font-black">{{ $notice->t('title') }}</div>
                    <p class="line-clamp-2 text-sm text-slate-500">{{ \Illuminate\Support\Str::limit(strip_tags($notice->t('body')), 140) }}</p>
                    <div class="mt-1 text-xs text-slate-400">{{ $notice->author?->displayName() }}</div>
                </div>
            </a>
        @empty
            <x-empty icon="📢" :text="__('No notices yet.')" />
        @endforelse
    </div>
    <div class="mt-5">{{ $notices->links() }}</div>
@endsection
