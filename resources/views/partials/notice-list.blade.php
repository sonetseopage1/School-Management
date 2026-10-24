@forelse ($notices as $notice)
    <a href="{{ route('app.notices.show', $notice) }}" class="flex gap-3 rounded-2xl p-3 transition hover:bg-slate-50">
        <div class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl {{ $notice->is_important ? 'bg-red-50 text-red-500' : 'bg-blue-50 text-brand' }}">
            <span class="text-base font-black leading-none">{{ n($notice->published_at->format('d')) }}</span>
            <span class="text-[9px] font-black uppercase">{{ dfmt($notice->published_at, 'M') }}</span>
        </div>
        <div class="min-w-0">
            <div class="truncate font-black">{{ $notice->t('title') }}</div>
            <div class="line-clamp-1 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit(strip_tags($notice->t('body')), 90) }}</div>
        </div>
    </a>
@empty
    <p class="p-4 text-center text-sm text-slate-400">{{ __('No notices yet.') }}</p>
@endforelse
