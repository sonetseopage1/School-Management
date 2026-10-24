@extends('layouts.app')
@section('title', __('New message'))
@section('content')
    <x-head :title="__('New message')" :back="route('app.messages')" />
    <div class="card max-w-2xl">
        <input id="search" class="input mb-3" placeholder="🔍 {{ __('Search people…') }}">
        <div id="people" class="max-h-[60vh] divide-y divide-slate-100 overflow-y-auto">
            @forelse ($recipients as $r)
                <a href="{{ route('app.messages.thread', $r) }}" data-name="{{ strtolower($r->name.' '.$r->name_bn) }}" class="person flex items-center gap-3 py-3 hover:bg-slate-50">
                    <img src="{{ $r->avatarUrl() }}" class="h-11 w-11 rounded-2xl object-cover" alt="">
                    <div class="min-w-0 flex-1"><div class="truncate font-bold">{{ $r->displayName() }}</div><div class="text-xs text-slate-400">{{ __(ucfirst($r->role)) }}</div></div>
                    <span class="text-slate-300">›</span>
                </a>
            @empty
                <p class="py-6 text-center text-sm text-slate-400">{{ __('No one to message.') }}</p>
            @endforelse
        </div>
    </div>
    <script>
        document.getElementById('search').addEventListener('input', e => {
            const q = e.target.value.toLowerCase();
            document.querySelectorAll('.person').forEach(p => p.classList.toggle('hidden', !p.dataset.name.includes(q)));
        });
    </script>
@endsection
