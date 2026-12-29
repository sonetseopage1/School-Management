@props(['eyebrow' => null, 'title', 'sub' => null, 'photo' => null, 'docked' => false])
@php $me = auth()->user(); @endphp
<div {{ $attributes->merge(['class' => 'dash-hero'.($docked ? ' dash-hero-docked' : '')]) }}>
    <div class="relative flex items-center gap-3.5">
        @if ($photo)
            <img src="{{ $photo }}" class="h-14 w-14 shrink-0 rounded-full border-2 border-white/70 bg-white object-cover shadow-lg" alt="">
        @else
            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full border-2 border-white/70 bg-white p-1 shadow-lg">
                <x-school-logo class="h-full w-full"><span class="text-2xl text-brand"><x-icon name="🎓" /></span></x-school-logo>
            </span>
        @endif
        <div class="min-w-0 border-l border-white/20 pl-3.5">
            <div class="text-sm font-bold text-blue-100">{{ $eyebrow ?? __('Welcome back') }} 👋</div>
            <div class="truncate text-2xl font-black leading-tight">{{ $title }}</div>
            @if ($sub)<div class="truncate text-sm text-blue-100">{{ $sub }}</div>@endif
        </div>
    </div>
    @if (trim($slot))
        <div class="relative mt-4 grid grid-cols-3 gap-2">{{ $slot }}</div>
    @endif
</div>
