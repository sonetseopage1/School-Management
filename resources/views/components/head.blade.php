@props(['title' => null, 'back' => null, 'sub' => null])
<div class="no-print mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="min-w-0">
        @if ($back)<a href="{{ $back }}" class="text-sm font-extrabold text-brand">← {{ __('Back') }}</a>@endif
        @if ($title)<h1 class="text-2xl font-black leading-tight">{{ $title }}</h1>@endif
        @if ($sub)<p class="text-sm text-slate-500">{{ $sub }}</p>@endif
    </div>
    <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
</div>
