@extends('layouts.app')
@section('title', __('Class Promotion'))
@section('content')
    <x-head :title="__('Promote students')" :sub="__('Move a whole class to the next class in one step.')" />

    <form method="GET" class="card mb-5 grid gap-3 sm:grid-cols-3">
        <div class="sm:col-span-2">
            <x-class-section :classes="$classes" :class-id="$from" :section-id="request('section')" class-key="from" :submit="true" />
        </div>
        <p class="self-end text-xs text-slate-400">{{ __('Step 1: choose the class (and optionally a section) to promote from.') }}</p>
    </form>

    @if ($from)
        @if ($students->isEmpty())
            <x-empty icon="🎓" :text="__('No active students in this class.')" />
        @else
            <form method="POST" action="{{ route('app.promotions.store') }}" id="promoteForm">
                @csrf
                <input type="hidden" name="from_class_id" value="{{ $from }}">
                <div class="card mb-5 grid gap-3 sm:grid-cols-4">
                    <div class="sm:col-span-2">
                        <x-class-section :classes="$classes->where('id', '!=', $from)->values()" :class-id="$suggest?->id" class-key="to_class_id" section-key="to_section_id" :section-blank="__('No section')" />
                        <p class="mt-1 text-xs text-slate-400">{{ __('Leave the class empty to mark selected students as passed out (graduated).') }}</p>
                    </div>
                    <x-field name="academic_year" :label="__('New academic year')" :value="(int) config('school.academic_year') + 1" />
                    <div class="self-end"><button class="btn-primary w-full" onclick="return confirm('{{ __('Promote the selected students?') }}')">⬆️ {{ __('Promote selected') }}</button></div>
                </div>

                <div class="card !p-0">
                    <div class="flex items-center justify-between border-b border-slate-100 p-4">
                        <label class="flex items-center gap-2 text-sm font-extrabold"><input type="checkbox" id="checkAll" checked class="h-5 w-5 rounded"> {{ __('Select all') }} ({{ n($students->count()) }})</label>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach ($students as $s)
                            <label class="flex cursor-pointer items-center gap-3 p-3 hover:bg-slate-50">
                                <input type="checkbox" name="students[]" value="{{ $s->id }}" checked class="stu h-5 w-5 rounded">
                                <img src="{{ $s->photoUrl() }}" class="h-10 w-10 rounded-xl object-cover" alt="">
                                <div class="min-w-0"><div class="truncate font-bold">{{ $s->t('name') }}</div><div class="text-xs text-slate-400">{{ $s->classLabel() }} · {{ __('Roll') }} {{ n($s->roll ?? '—') }}</div></div>
                            </label>
                        @endforeach
                    </div>
                </div>
            </form>
            <script>
                document.getElementById('checkAll').addEventListener('change', e => document.querySelectorAll('.stu').forEach(c => c.checked = e.target.checked));
            </script>
        @endif
    @endif

    @if ($history->count())
        <div class="card mt-6">
            <h2 class="font-black">🕘 {{ __('Recent promotions') }}</h2>
            <div class="mt-3 space-y-2 text-sm">
                @foreach ($history as $h)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2">
                        <span class="font-bold">{{ $h->student?->t('name') }}</span>
                        <span class="text-slate-500">{{ $h->fromClass?->t('name') }} → {{ $h->toClass?->t('name') ?? __('Passed out') }}</span>
                        <span class="text-xs text-slate-400">{{ dfmt($h->created_at) }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection
