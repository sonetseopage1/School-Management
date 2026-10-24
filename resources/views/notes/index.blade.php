@extends('layouts.app')
@section('title', __('Class Notes'))
@section('content')
    <x-head :title="__('Class notes')">
        @if ($mine)<a href="{{ route('app.notes.create') }}" class="btn-primary">➕ {{ __('Share a note') }}</a>@endif
    </x-head>
    @include('partials.child-switch')

    <div class="grid gap-3 md:grid-cols-2">
        @forelse ($notes as $note)
            <article class="card">
                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    @if ($note->subject)<span class="badge bg-purple-50 text-purple-600">{{ $note->subject->t('name') }}</span>@endif
                    @if ($mine)<span class="badge bg-blue-50 text-brand">{{ $note->schoolClass->t('name') }} {{ $note->section ? '— '.$note->section->name : '' }}</span>@endif
                    <span class="text-slate-400">{{ dfmt($note->created_at) }}</span>
                </div>
                <h2 class="mt-2 font-black">{{ $note->title }}</h2>
                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $note->body }}</p>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    @if ($note->attachment)<a href="{{ asset($note->attachment) }}" target="_blank" class="btn-soft btn-sm">📎 {{ __('Attachment') }}</a>@endif
                    <span class="text-xs text-slate-400">— {{ $note->teacher->displayName() }}</span>
                    @if ($mine)
                        <a href="{{ route('app.notes.edit', $note) }}" class="btn-soft btn-sm ml-auto">✏️</a>
                        <form method="POST" action="{{ route('app.notes.destroy', $note) }}" data-confirm="{{ __('Delete?') }}">@csrf @method('DELETE')<button class="btn-danger btn-sm">🗑️</button></form>
                    @endif
                </div>
            </article>
        @empty
            <div class="col-span-full"><x-empty icon="📒" :text="__('No notes yet.')" /></div>
        @endforelse
    </div>
    <div class="mt-5">{{ $notes->links() }}</div>
@endsection
