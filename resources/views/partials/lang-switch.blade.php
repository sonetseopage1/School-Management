@php($locale = app()->getLocale())
<div class="flex shrink-0 items-center gap-0.5 rounded-full border border-slate-200 bg-slate-100 p-0.5" role="group" aria-label="{{ __('Change language') }}">
    <a href="{{ route('locale', 'bn') }}" title="বাংলা" aria-label="বাংলা" @if ($locale === 'bn') aria-current="true" @endif
       class="flex h-7 w-7 items-center justify-center rounded-full transition sm:h-8 sm:w-9 {{ $locale === 'bn' ? 'bg-white shadow' : 'opacity-50 hover:opacity-100' }}">
        <svg viewBox="0 0 20 14" class="h-3.5 w-5 rounded-xs" aria-hidden="true">
            <rect width="20" height="14" fill="#006a4e"/>
            <circle cx="9" cy="7" r="4" fill="#f42a41"/>
        </svg>
    </a>
    <a href="{{ route('locale', 'en') }}" title="English" aria-label="English" @if ($locale === 'en') aria-current="true" @endif
       class="flex h-7 w-7 items-center justify-center rounded-full transition sm:h-8 sm:w-9 {{ $locale === 'en' ? 'bg-white shadow' : 'opacity-50 hover:opacity-100' }}">
        <svg viewBox="0 0 20 14" class="h-3.5 w-5 rounded-xs" aria-hidden="true">
            <rect width="20" height="14" fill="#fff"/>
            <path d="M0 .54h20M0 2.69h20M0 4.85h20M0 7h20M0 9.15h20M0 11.31h20M0 13.46h20" stroke="#b22234" stroke-width="1.08"/>
            <rect width="9" height="7.54" fill="#3c3b6e"/>
            <path d="M1.500 1.500h.01M4.500 1.500h.01M7.500 1.500h.01M3 3.7h.01M6 3.7h.01M1.500 5.900h.01M4.500 5.900h.01M7.500 5.900h.01" stroke="#fff" stroke-width="1" stroke-linecap="round"/>
        </svg>
    </a>
</div>
