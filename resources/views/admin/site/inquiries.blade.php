@extends('layouts.app')
@section('title', __('Inquiries'))
@section('content')
    <x-head :title="__('Website inquiries')" :sub="__('Messages from the contact and admission forms.')" />
    <div class="space-y-3">
        @forelse ($inquiries as $q)
            <div class="card !p-4 {{ $q->is_handled ? 'opacity-60' : '' }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="font-black">{{ $q->name }} <span class="badge {{ $q->type === 'admission' ? 'bg-green-50 text-green-600' : 'bg-blue-50 text-brand' }}">{{ __(ucfirst($q->type)) }}</span></div>
                    <div class="text-xs text-slate-400">{{ dfmt($q->created_at, 'd M Y, h:i A') }}</div>
                </div>
                <div class="mt-1 text-sm text-slate-500">
                    @if ($q->phone)<a href="tel:{{ $q->phone }}" class="font-bold text-brand">📞 {{ $q->phone }}</a> @endif
                    @if ($q->email)<a href="mailto:{{ $q->email }}" class="ml-2 font-bold text-brand">✉️ {{ $q->email }}</a>@endif
                </div>
                @if ($q->subject)<div class="mt-2 text-sm font-bold">{{ $q->subject }}</div>@endif
                <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $q->message }}</p>
                <div class="mt-3 flex gap-2">
                    <form method="POST" action="{{ route('app.site.inquiries.toggle', $q) }}">@csrf<button class="btn-soft btn-sm">{{ $q->is_handled ? '↩️ '.__('Mark as new') : '✅ '.__('Mark as handled') }}</button></form>
                    <form method="POST" action="{{ route('app.site.inquiries.destroy', $q) }}" data-confirm="{{ __('Delete?') }}">@csrf @method('DELETE')<button class="btn-danger btn-sm">🗑️</button></form>
                </div>
            </div>
        @empty
            <x-empty icon="✉️" :text="__('No inquiries yet.')" />
        @endforelse
    </div>
    <div class="mt-5">{{ $inquiries->links() }}</div>
@endsection
