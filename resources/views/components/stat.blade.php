@props(['icon', 'label', 'value', 'tone' => 'blue', 'href' => null, 'sub' => null])
@php
    $tones = [
        'blue' => 'bg-blue-50 text-brand', 'green' => 'bg-green-50 text-green-600', 'orange' => 'bg-orange-50 text-orange-500',
        'pink' => 'bg-pink-50 text-pink-500', 'purple' => 'bg-purple-50 text-purple-600', 'red' => 'bg-red-50 text-red-500', 'yellow' => 'bg-yellow-50 text-yellow-600',
    ];
@endphp
<{{ $href ? 'a href='.$href : 'div' }} class="card flex items-center gap-3 !p-4 {{ $href ? 'transition hover:-translate-y-0.5' : '' }}">
    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-2xl {{ $tones[$tone] ?? $tones['blue'] }}"><x-icon :name="$icon" /></div>
    <div class="min-w-0">
        <div class="truncate text-xl font-black leading-tight">{{ $value }}</div>
        <div class="truncate text-xs font-bold text-slate-500">{{ $label }}</div>
        @if ($sub)<div class="truncate text-[11px] text-slate-400">{{ $sub }}</div>@endif
    </div>
</{{ $href ? 'a' : 'div' }}>
