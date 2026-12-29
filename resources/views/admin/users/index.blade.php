@extends('layouts.app')
@section('title', __('People'))
@section('content')
    <x-head :title="__('People')">
        <a href="{{ route('app.users.create', ['role' => $role]) }}" class="btn-primary">➕ {{ __('Add') }} {{ \App\Models\User::roleName($role) }}</a>
    </x-head>

    <div class="no-scrollbar -mx-4 mb-4 flex gap-2 overflow-x-auto px-4 lg:mx-0 lg:px-0">
        @foreach ($roles as $r)
            <a href="{{ route('app.users.index', ['role' => $r]) }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-extrabold {{ $r === $role ? 'bg-brand text-white shadow-md' : 'bg-white text-slate-500' }}">{{ \App\Models\User::roleName($r) }}</a>
        @endforeach
    </div>

    <form class="mb-4 flex gap-2" method="GET">
        <input type="hidden" name="role" value="{{ $role }}">
        <input name="q" value="{{ request('q') }}" class="input" placeholder="🔍 {{ __('Search name, phone or email') }}">
        <button class="btn-soft">{{ __('Search') }}</button>
    </form>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($users as $u)
            <div class="card flex items-center gap-3 !p-4">
                <img src="{{ $u->avatarUrl() }}" class="h-14 w-14 shrink-0 rounded-2xl object-cover" alt="">
                <div class="min-w-0 flex-1">
                    <div class="truncate font-black">{{ $u->displayName() }} @unless ($u->is_active)<span class="badge bg-slate-100 text-slate-500">{{ __('Inactive') }}</span>@endunless</div>
                    <div class="truncate text-xs text-slate-500">{{ $u->phone ?: $u->email }}</div>
                    @if (auth()->user()->isSuperAdmin() && $u->branch)<div class="truncate text-xs font-bold text-slate-400"><x-icon name="🏢" /> {{ $u->branch->t('name') }}</div>@endif
                    @if ($role === 'teacher' && $u->profile)<div class="truncate text-xs font-bold text-brand">{{ $u->profile->t('designation') }}</div>@endif
                    @if ($role === 'guardian')<div class="text-xs text-slate-400">🎓 {{ n($u->children->count()) }} {{ __('children') }}</div>@endif
                </div>
                <div class="flex flex-col gap-1">
                    <a href="{{ route('app.users.edit', $u) }}" class="btn-soft btn-sm">✏️</a>
                    @if ($u->id !== auth()->id())
                        <form method="POST" action="{{ route('app.users.destroy', $u) }}" data-confirm="{{ __('Delete this account?') }}">@csrf @method('DELETE')<button class="btn-danger btn-sm w-full">🗑️</button></form>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full"><x-empty :text="__('No accounts found.')" /></div>
        @endforelse
    </div>
    <div class="mt-5">{{ $users->links() }}</div>
@endsection
