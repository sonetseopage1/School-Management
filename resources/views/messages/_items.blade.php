{{-- Chat bubbles (WhatsApp style) with a date chip whenever the day changes. $previous is the date of the message before the first one shown. --}}
@php
    $meId = auth()->id();
    $lastDay = $previous?->toDateString();
@endphp
@foreach ($messages as $m)
    @php $day = $m->created_at->toDateString(); $mine = $m->sender_id === $meId; @endphp
    @if ($day !== $lastDay)
        <div class="flex justify-center py-1"><span class="rounded-lg bg-white/90 px-3 py-1 text-[11px] font-bold uppercase text-slate-500 shadow-sm">{{ $m->created_at->isToday() ? __('Today') : ($m->created_at->isYesterday() ? __('Yesterday') : dfmt($m->created_at, 'd M Y')) }}</span></div>
        @php $lastDay = $day; @endphp
    @endif
    <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}" data-msg="{{ $m->id }}">
        <div class="relative max-w-[82%] rounded-xl px-2.5 pb-1 pt-1.5 text-[15px] leading-snug text-slate-800 shadow-[0_1px_0.5px_rgba(11,20,26,.13)] {{ $mine ? 'rounded-tr-none bg-[#d9fdd3]' : 'rounded-tl-none bg-white' }}">
            <span class="absolute top-0 h-3 w-3 {{ $mine ? '-right-2 bg-[#d9fdd3] [clip-path:polygon(0_0,0_100%,100%_0)]' : '-left-2 bg-white [clip-path:polygon(100%_0,0_0,100%_100%)]' }}"></span>
            @if ($m->student)<div class="mb-0.5 text-[11px] font-extrabold text-brand">🎓 {{ $m->student->name }}</div>@endif
            <span class="whitespace-pre-line break-words">{{ $m->body }}</span>
            <span class="float-right ml-3 mt-1.5 flex items-center gap-0.5 text-[11px] text-slate-500">
                {{ dfmt($m->created_at, 'h:i A') }}
                @if ($mine)
                    <svg data-tick="{{ $m->id }}" viewBox="0 0 18 18" width="16" height="16" fill="none" stroke="{{ $m->read_at ? '#53bdeb' : '#8696a0' }}" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-label="{{ $m->read_at ? __('Seen') : __('Sent') }}"><path d="m1.5 9.5 3.5 3.5L12 5.500"/><path d="m8 12.500 1 .5L16.500 5.500"/></svg>
                @endif
            </span>
        </div>
    </div>
@endforeach
