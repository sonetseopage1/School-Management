@extends('layouts.app')
@section('title', __('Messages'))
@section('content')
    <x-head :title="__('Messages')">
        <a href="{{ route('app.messages.new') }}" class="btn-primary">✍️ {{ __('New message') }}</a>
    </x-head>
    <div id="threads" data-live-refresh="8" class="card divide-y divide-slate-100 !p-0">
        @forelse ($threads as $t)
            <a href="{{ route('app.messages.thread', $t['user']) }}" class="flex items-center gap-3 p-4 transition hover:bg-slate-50">
                <img src="{{ $t['user']->avatarUrl() }}" class="h-12 w-12 shrink-0 rounded-2xl object-cover" alt="">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2">
                        <div class="truncate font-black">{{ $t['user']->displayName() }} <span class="text-[10px] font-bold text-slate-400">{{ $t['user']->roleLabel() }}</span></div>
                        <div class="shrink-0 text-[11px] text-slate-400">{{ $t['last']->created_at->diffForHumans(null, true, true) }}</div>
                    </div>
                    <div class="truncate text-sm {{ $t['unread'] ? 'font-bold text-ink' : 'text-slate-500' }}">{{ $t['last']->sender_id === auth()->id() ? __('You').': ' : '' }}{{ $t['last']->body }}</div>
                </div>
                @if ($t['unread'])<span class="flex h-6 min-w-6 items-center justify-center rounded-full bg-[#00a884] px-1.5 text-xs font-black text-white">{{ n($t['unread']) }}</span>@endif
            </a>
        @empty
            <div class="p-6"><x-empty icon="💌" :text="__('No conversations yet.')"><a href="{{ route('app.messages.new') }}" class="btn-primary">✍️ {{ __('Start one') }}</a></x-empty></div>
        @endforelse
    </div>
@endsection
