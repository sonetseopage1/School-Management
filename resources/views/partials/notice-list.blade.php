@php $chips = ['bg-sky-50 text-sky-600', 'bg-violet-50 text-violet-600', 'bg-emerald-50 text-emerald-600', 'bg-amber-50 text-amber-600']; @endphp
<div class="divide-y divide-slate-100">
@forelse ($notices as $notice)
    <a href="{{ route('app.notices.show', $notice) }}" class="flex items-center gap-3 py-3 transition hover:bg-slate-50/60">
        <div class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl {{ $notice->is_important ? 'bg-rose-50 text-rose-500' : $chips[$loop->index % 4] }}">
            <span class="text-base font-black leading-none">{{ n($notice->published_at->format('d')) }}</span>
            <span class="text-[9px] font-black uppercase">{{ dfmt($notice->published_at, 'M') }}</span>
        </div>
        <div class="min-w-0 flex-1">
            <div class="truncate font-black">{{ $notice->t('title') }}</div>
            <div class="line-clamp-1 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit(strip_tags($notice->t('body')), 90) }}</div>
        </div>
        <span class="text-lg font-black text-slate-300">›</span>
    </a>
@empty
    <p class="p-4 text-center text-sm text-slate-400">{{ __('No notices yet.') }}</p>
@endforelse
</div>
