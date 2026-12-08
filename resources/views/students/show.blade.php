@extends('layouts.app')
@section('title', $student->t('name'))
@section('content')
    @php $me = auth()->user(); @endphp
    <x-head :back="route('app.students.index')">
        @if ($me->hasRole('admin'))
            <a href="{{ route('app.students.edit', $student) }}" class="btn-soft">✏️ {{ __('Edit') }}</a>
        @endif
        <a href="{{ route('app.idcards.print', ['students' => [$student->id]]) }}" target="_blank" class="btn-ghost"><x-icon name="🪪" /> {{ __('ID Card') }}</a>
    </x-head>

    <div class="card flex flex-col items-center gap-4 text-center sm:flex-row sm:text-left">
        <img src="{{ $student->photoUrl() }}" class="h-28 w-28 rounded-3xl object-cover shadow-lg" alt="">
        <div class="flex-1">
            <h1 class="text-2xl font-black">{{ $student->t('name') }}</h1>
            <div class="text-slate-500">{{ $student->classLabel() }} @if ($student->roll)· {{ __('Roll') }} {{ n($student->roll) }}@endif</div>
            <div class="mt-2 flex flex-wrap justify-center gap-2 sm:justify-start">
                <span class="badge bg-blue-50 text-brand">{{ $student->student_code }}</span>
                <span class="badge bg-slate-100 text-slate-600">{{ __(ucfirst($student->gender)) }}</span>
                @if ($student->blood_group)<span class="badge bg-red-50 text-red-500">🩸 {{ $student->blood_group }}</span>@endif
                <span class="badge {{ $student->status === 'active' ? 'bg-green-50 text-green-600' : 'bg-slate-100 text-slate-500' }}">{{ __(ucfirst($student->status)) }}</span>
            </div>
        </div>
        @if ($student->guardian)
            <div class="rounded-2xl bg-pink-50 p-4 text-sm">
                <div class="text-xs font-bold text-pink-400">👨‍👩‍👧 {{ __('Guardian') }}</div>
                <div class="font-black">{{ $student->guardian->displayName() }}</div>
                <div class="text-slate-500">{{ $student->guardian->phone }}</div>
                <a href="{{ route('app.messages.thread', $student->guardian) }}" class="mt-1 inline-block text-xs font-extrabold text-brand">💌 {{ __('Message') }}</a>
            </div>
        @endif
    </div>

    <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat icon="✅" tone="green" :label="__('Attendance')" :value="$att['total'] ? n($att['percent']).'%' : '—'" :sub="n($att['present']).' / '.n($att['total'])" />
        <x-stat icon="🚫" tone="red" :label="__('Absent days')" :value="n($att['absent'])" />
        <x-stat icon="⏰" tone="yellow" :label="__('Late')" :value="n($att['late'])" />
        <x-stat icon="🎂" tone="pink" :label="__('Date of birth')" :value="dfmt($student->dob)" />
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <div class="card">
            <h2 class="font-black">🏆 {{ __('Published results') }}</h2>
            @forelse ($results as $r)
                <a href="{{ route('app.exams.reportcard', [$r['exam'], $student]) }}" target="_blank" class="mt-3 flex items-center justify-between rounded-2xl bg-slate-50 p-3 hover:bg-blue-50">
                    <div><div class="font-bold">{{ $r['exam']->t('name') }}</div><div class="text-xs text-slate-500">{{ __('Total') }} {{ n($r['row']['total']) }}/{{ n($r['row']['full']) }}</div></div>
                    <div class="text-right"><div class="font-black {{ $r['row']['passed'] ? 'text-green-600' : 'text-red-500' }}">{{ $r['row']['passed'] ? 'GPA '.n(number_format($r['row']['gpa'], 2)) : __('Failed') }}</div><div class="text-xs text-slate-400">{{ $r['row']['position'] ? '#'.n($r['row']['position']) : '' }}</div></div>
                </a>
            @empty
                <p class="mt-3 text-sm text-slate-400">{{ __('No published results.') }}</p>
            @endforelse
        </div>

        <div class="card">
            <h2 class="font-black">💰 {{ __('Recent fees') }}</h2>
            @forelse ($fees as $f)
                <div class="mt-3 flex items-center justify-between rounded-2xl bg-slate-50 p-3">
                    <div><div class="font-bold">{{ $f->title }}</div><div class="text-xs text-slate-500">{{ money($f->amount) }}</div></div>
                    <span class="badge {{ ['paid' => 'bg-green-50 text-green-600', 'partial' => 'bg-yellow-50 text-yellow-700', 'unpaid' => 'bg-red-50 text-red-500'][$f->status] }}">{{ __(ucfirst($f->status)) }}</span>
                </div>
            @empty
                <p class="mt-3 text-sm text-slate-400">{{ __('No fees.') }}</p>
            @endforelse
        </div>

        <div class="card lg:col-span-2">
            <h2 class="font-black">🌟 {{ __('Teacher remarks') }}</h2>
            @if ($me->hasRole('admin', 'teacher'))
                <form method="POST" action="{{ route('app.remarks.store', $student) }}" class="mt-3 grid gap-2 rounded-2xl bg-slate-50 p-3 sm:grid-cols-6">
                    @csrf
                    <select name="type" class="input sm:col-span-1">@foreach (['praise', 'general', 'concern'] as $t)<option value="{{ $t }}">{{ __(ucfirst($t)) }}</option>@endforeach</select>
                    <select name="rating" class="input sm:col-span-1"><option value="">{{ __('Rating') }}</option>@foreach ([5, 4, 3, 2, 1] as $r)<option value="{{ $r }}">{{ str_repeat('★', $r) }}</option>@endforeach</select>
                    <input name="body" required class="input sm:col-span-3" placeholder="{{ __('Write a remark about progress or behaviour…') }}">
                    <button class="btn-primary sm:col-span-1">{{ __('Add') }}</button>
                </form>
            @endif
            <div class="mt-2 divide-y divide-slate-100">
                @forelse ($student->remarks->sortByDesc('created_at') as $r)
                    <div class="flex items-start justify-between gap-3 py-3">
                        <div>
                            <span class="badge {{ ['praise' => 'bg-green-50 text-green-600', 'concern' => 'bg-red-50 text-red-500', 'general' => 'bg-blue-50 text-brand'][$r->type] }}">{{ __(ucfirst($r->type)) }}</span>
                            @if ($r->rating)<span class="text-xs text-yellow-500">{{ str_repeat('★', $r->rating) }}</span>@endif
                            <p class="mt-1 text-sm">{{ $r->body }}</p>
                            <div class="text-xs text-slate-400">— {{ $r->teacher->displayName() }}, {{ dfmt($r->created_at) }}</div>
                        </div>
                        @if ($me->hasRole('admin') || $r->teacher_id === $me->id)
                            <form method="POST" action="{{ route('app.remarks.destroy', $r) }}" data-confirm="{{ __('Delete?') }}">@csrf @method('DELETE')<button class="text-red-400">🗑️</button></form>
                        @endif
                    </div>
                @empty
                    <p class="py-3 text-sm text-slate-400">{{ __('No remarks yet.') }}</p>
                @endforelse
            </div>
        </div>

        @if ($student->promotions->count())
            <div class="card lg:col-span-2">
                <h2 class="font-black">⬆️ {{ __('Promotion history') }}</h2>
                <div class="mt-3 space-y-2 text-sm">
                    @foreach ($student->promotions as $p)
                        <div class="rounded-xl bg-slate-50 px-3 py-2">{{ $p->fromClass?->t('name') }} → {{ $p->toClass?->t('name') ?? __('Passed out') }} <span class="text-xs text-slate-400">({{ $p->academic_year }} · {{ dfmt($p->created_at) }})</span></div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endsection
