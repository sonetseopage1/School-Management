@php
    $branchUser = auth()->user();
    $branchChoices = \App\Support\BranchContext::choices();
    $pickedBranch = \App\Support\BranchContext::picked();
@endphp
@if ($branchUser->isSuperAdmin())
    <form method="POST" action="{{ route('app.branches.switch') }}" class="no-print shrink-0">
        @csrf
        <label class="sr-only" for="branchSwitch">{{ __('Branch') }}</label>
        <select id="branchSwitch" name="branch" onchange="this.form.submit()" class="h-10 max-w-[9.5rem] truncate rounded-xl border-0 bg-slate-100 px-3 text-xs font-extrabold text-ink sm:max-w-[14rem] sm:text-sm {{ $pickedBranch ? 'ring-2 ring-brand' : '' }}">
            <option value="">{{ __('All branches') }}</option>
            @foreach ($branchChoices as $choice)
                <option value="{{ $choice->id }}" @selected($pickedBranch?->id === $choice->id)>{{ $choice->t('name') }}</option>
            @endforeach
        </select>
    </form>
@elseif ($branchUser->branch)
    <span class="no-print max-w-[12rem] shrink-0 truncate rounded-xl bg-slate-100 px-3 py-2.5 text-xs font-extrabold text-slate-600 {{ ($onNavy ?? false) ? 'inline-flex items-center gap-1.5 !rounded-full !bg-white/12 !text-white ring-1 ring-white/15' : 'hidden sm:inline-block' }}" title="{{ __('Your branch') }}"><x-icon name="🏢" /> {{ $branchUser->branch->t('name') }}</span>
@endif
