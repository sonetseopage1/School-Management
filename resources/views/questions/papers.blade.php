@extends('layouts.app')
@section('title', __('Question Papers'))
@section('content')
    <x-head :title="__('Question papers')">
        <a href="{{ route('app.questions.index') }}" class="btn-ghost">❓ {{ __('Question bank') }}</a>
        <a href="{{ route('app.papers.generate') }}" class="btn-primary">⚡ {{ __('Generate paper') }}</a>
    </x-head>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($papers as $p)
            <div class="card">
                <a href="{{ route('app.papers.show', $p) }}" class="block">
                    <div class="font-black">{{ $p->title }}</div>
                    <div class="text-sm text-slate-500">{{ $p->schoolClass->t('name') }} · {{ $p->subject->t('name') }}</div>
                    <div class="mt-2 text-xs text-slate-400">📝 {{ n($p->questions_count) }} {{ __('questions') }} · {{ n($p->total_marks) }} {{ __('marks') }} · ⏱ {{ n($p->duration) }} {{ __('min') }}</div>
                </a>
                <div class="mt-3 flex gap-2">
                    <a href="{{ route('app.papers.show', $p) }}" class="btn-soft btn-sm" target="_blank">🖨️ {{ __('Open / Print') }}</a>
                    <form method="POST" action="{{ route('app.papers.destroy', $p) }}" data-confirm="{{ __('Delete?') }}">@csrf @method('DELETE')<button class="btn-danger btn-sm">🗑️</button></form>
                </div>
            </div>
        @empty
            <div class="col-span-full"><x-empty icon="📄" :text="__('No question papers yet.')"><a href="{{ route('app.papers.generate') }}" class="btn-primary">⚡ {{ __('Generate paper') }}</a></x-empty></div>
        @endforelse
    </div>
    <div class="mt-5">{{ $papers->links() }}</div>
@endsection
