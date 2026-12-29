@php
    $colors = ['text-brand', 'text-green-600', 'text-orange-500', 'text-purple-600'];
@endphp
<article class="overflow-hidden rounded-3xl border border-slate-100 bg-white transition hover:-translate-y-1 hover:shadow-soft">
    <img class="h-48 w-full object-cover object-top sm:h-64" src="{{ $p->user->avatarUrl() }}" alt="{{ $p->user->displayName() }}" loading="lazy">
    <div class="p-4 sm:p-5">
        <div class="text-xs font-extrabold uppercase {{ $colors[$p->id % 4] }}">{{ $p->t('designation') }}</div>
        @if ($p->user->branch)<div class="mt-1.5 inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-bold text-brand"><x-icon name="🏢" /> {{ $p->user->branch->t('name') }}</div>@endif
        <h3 class="mt-2 text-lg font-black leading-tight sm:text-xl">{{ $p->user->displayName() }}</h3>
        <p class="mt-1 text-sm text-slate-500">{{ $p->t('qualification') }}@if ($p->experience_years) · {{ __(':n years of experience', ['n' => n($p->experience_years)]) }}@endif</p>
        @if ($p->t('specialty'))
            <div class="mt-4 border-t border-slate-100 pt-3 text-sm text-slate-500">📚 {{ $p->t('specialty') }}</div>
        @endif
        @if (! empty($full) && $p->t('bio'))
            <p class="mt-3 text-sm leading-6 text-slate-500">{{ $p->t('bio') }}</p>
        @endif
    </div>
</article>
