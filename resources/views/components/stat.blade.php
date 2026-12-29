@props(['icon', 'label', 'value', 'tone' => 'blue', 'href' => null, 'sub' => null])
@php
    $tones = [
        'blue' => ['from-sky-50 border-sky-100', 'bg-sky-100 text-sky-600', 'bg-sky-100 text-sky-600'],
        'green' => ['from-emerald-50 border-emerald-100', 'bg-emerald-100 text-emerald-600', 'bg-emerald-100 text-emerald-600'],
        'orange' => ['from-orange-50 border-orange-100', 'bg-orange-100 text-orange-500', 'bg-orange-100 text-orange-500'],
        'pink' => ['from-rose-50 border-rose-100', 'bg-rose-100 text-rose-500', 'bg-rose-100 text-rose-500'],
        'purple' => ['from-violet-50 border-violet-100', 'bg-violet-100 text-violet-600', 'bg-violet-100 text-violet-600'],
        'red' => ['from-red-50 border-red-100', 'bg-red-100 text-red-500', 'bg-red-100 text-red-500'],
        'yellow' => ['from-amber-50 border-amber-100', 'bg-amber-100 text-amber-600', 'bg-amber-100 text-amber-600'],
    ];
    [$box, $chip, $arrow] = $tones[$tone] ?? $tones['blue'];
@endphp
<{{ $href ? 'a href='.$href : 'div' }} class="flex items-center gap-3 rounded-3xl border bg-gradient-to-br {{ $box }} to-white p-3.5 shadow-[0_8px_22px_-14px_rgba(23,49,92,.35)] {{ $href ? 'transition active:scale-[.98] lg:hover:-translate-y-0.5' : '' }}">
    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-2xl {{ $chip }}"><x-icon :name="$icon" /></div>
    <div class="min-w-0 flex-1">
        <div class="truncate text-xl font-black leading-tight">{{ $value }}</div>
        <div class="truncate text-xs font-bold text-slate-500">{{ $label }}</div>
        @if ($sub)<div class="truncate text-[11px] text-slate-400">{{ $sub }}</div>@endif
    </div>
    @if ($href)<span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-sm font-black {{ $arrow }}">›</span>@endif
</{{ $href ? 'a' : 'div' }}>
