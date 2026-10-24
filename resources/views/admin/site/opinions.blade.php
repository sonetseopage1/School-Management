@extends('layouts.app')
@section('title', __('Opinions'))
@section('content')
    <x-head :title="__('Guardian & teacher opinions')" :sub="__('Approved opinions are displayed on the homepage.')" />
    <div class="grid gap-3 md:grid-cols-2">
        @forelse ($opinions as $o)
            <div class="card !p-4">
                <div class="flex items-center gap-3">
                    <img src="{{ $o->user->avatarUrl() }}" class="h-11 w-11 rounded-full object-cover" alt="">
                    <div class="min-w-0 flex-1"><div class="truncate font-black">{{ $o->user->displayName() }}</div><div class="text-xs text-slate-400">{{ __(ucfirst($o->user->role)) }} · {{ dfmt($o->created_at) }}</div></div>
                    <span class="text-yellow-500">{{ str_repeat('★', $o->rating) }}</span>
                </div>
                <p class="mt-3 text-sm leading-6 text-slate-600">“{{ $o->body }}”</p>
                <div class="mt-3 flex gap-2">
                    <form method="POST" action="{{ route('app.site.opinions.toggle', $o) }}">@csrf<button class="{{ $o->is_approved ? 'btn-soft' : 'btn-primary' }} btn-sm">{{ $o->is_approved ? '🙈 '.__('Hide') : '✅ '.__('Approve & show') }}</button></form>
                    <form method="POST" action="{{ route('app.site.opinions.destroy', $o) }}" data-confirm="{{ __('Delete?') }}">@csrf @method('DELETE')<button class="btn-danger btn-sm">🗑️</button></form>
                    <span class="badge ml-auto {{ $o->is_approved ? 'bg-green-50 text-green-600' : 'bg-yellow-50 text-yellow-700' }}">{{ $o->is_approved ? __('Published') : __('Pending') }}</span>
                </div>
            </div>
        @empty
            <div class="col-span-full"><x-empty icon="💬" :text="__('No opinions yet.')" /></div>
        @endforelse
    </div>
@endsection
