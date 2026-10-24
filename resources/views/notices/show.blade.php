@extends('layouts.app')
@section('title', __('Notice'))
@section('content')
    @php $me = auth()->user(); $canEdit = $me->hasRole('admin') || ($me->hasRole('teacher', 'accounts') && $notice->created_by === $me->id); @endphp
    <x-head :back="route('app.notices')">
        @if ($canEdit)
            <a href="{{ route('app.notices.edit', $notice) }}" class="btn-soft">✏️ {{ __('Edit') }}</a>
            <form method="POST" action="{{ route('app.notices.destroy', $notice) }}" data-confirm="{{ __('Delete this notice?') }}">@csrf @method('DELETE')<button class="btn-danger">🗑️</button></form>
        @endif
    </x-head>
    <article class="card max-w-3xl">
        <div class="flex flex-wrap gap-1.5">
            @if ($notice->is_important)<span class="badge bg-red-50 text-red-500">{{ __('Important') }}</span>@endif
            @if ($notice->is_public)<span class="badge bg-green-50 text-green-600">🌐 {{ __('Shown on homepage') }}</span>@endif
            <span class="badge bg-slate-100 text-slate-500">{{ __(ucfirst($notice->category)) }}</span>
        </div>
        <h1 class="mt-3 text-2xl font-black leading-tight">{{ $notice->t('title') }}</h1>
        <div class="mt-1 text-xs text-slate-400">{{ dfmt($notice->published_at, 'l, d F Y') }} · {{ $notice->author?->displayName() }}</div>
        <div class="mt-5 whitespace-pre-line leading-8 text-slate-700">{{ $notice->t('body') }}</div>
    </article>
@endsection
