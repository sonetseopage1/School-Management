@extends('layouts.app')
@section('title', __('Dashboard'))
@section('subtitle', dfmt(now(), 'l, d F Y'))
@section('content')
    @include('partials.child-switch')

    @if (! $student)
        <x-empty icon="🎓" :text="__('No student is linked to this account yet. Please contact the school office.')" />
    @else
        <div class="rounded-3xl border-b-4 border-sunshine bg-brand p-5 text-white shadow-xl">
            <div class="flex items-center gap-4">
                <img src="{{ $student->photoUrl() }}" class="h-16 w-16 rounded-2xl border-2 border-white/60 object-cover" alt="">
                <div class="min-w-0">
                    <div class="text-xs font-bold text-blue-100">{{ auth()->user()->hasRole('guardian') ? __('Your child') : __('Hello') }} 👋</div>
                    <div class="truncate text-xl font-black">{{ $student->t('name') }}</div>
                    <div class="text-sm text-blue-100">{{ $student->classLabel() }} @if ($student->roll)· {{ __('Roll') }} {{ n($student->roll) }}@endif</div>
                </div>
            </div>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <x-stat icon="✅" tone="green" :label="__('Attendance (this month)')" :value="$att['total'] ? n($att['percent']).'%' : '—'" :sub="n($att['present']).' '.__('present').' · '.n($att['absent']).' '.__('absent')" :href="route('app.my.attendance', ['student' => $student->id])" />
            <x-stat icon="🏆" tone="yellow" :label="__('Latest result')" :value="$result ? ($result['row']['passed'] ? 'GPA '.n(number_format($result['row']['gpa'], 2)) : __('Failed')) : '—'" :sub="$result ? $result['exam']->t('name') : null" :href="route('app.my.results', ['student' => $student->id])" />
            <x-stat icon="🥇" tone="purple" :label="__('Position')" :value="$result && $result['row']['position'] ? n($result['row']['position']).' / '.n($result['classSize']) : '—'" :href="route('app.my.performance', ['student' => $student->id])" />
            <x-stat icon="💰" tone="orange" :label="__('Fees due')" :value="money($due)" :href="route('app.my.fees', ['student' => $student->id])" />
        </div>

        <div class="mt-5 grid gap-5 lg:grid-cols-2">
            @if ($nextExam)
                <div class="card lg:col-span-2">
                    <h2 class="font-black">📝 {{ __('Upcoming exam') }}: {{ $nextExam->t('name') }}</h2>
                    <div class="no-scrollbar mt-3 flex gap-3 overflow-x-auto">
                        @foreach ($nextExam->examSubjects->take(8) as $es)
                            <div class="min-w-28 rounded-2xl bg-blue-50 p-3 text-center">
                                <div class="text-xs font-bold text-slate-500">{{ dfmt($es->exam_date, 'd M') }}</div>
                                <div class="mt-1 font-black text-brand">{{ $es->subject->t('name') }}</div>
                                <div class="text-[11px] text-slate-400">{{ $es->start_time ? \Carbon\Carbon::parse($es->start_time)->format('h:i A') : '' }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="flex items-center justify-between"><h2 class="font-black">📚 {{ __('Study Resources') }}</h2><a class="text-xs font-extrabold text-brand" href="{{ route('app.resources.index', ['student' => $student->id]) }}">{{ __('View all') }} →</a></div>
                <div class="mt-2 divide-y divide-slate-100">
                    @forelse ($resources as $resource)
                        <a href="{{ route('app.resources.show', ['resource' => $resource, 'student' => $student->id]) }}" class="block py-3"><div class="font-bold">{{ $resource->title }}</div><div class="text-xs text-slate-400">@if ($resource->category){{ $resource->category->t('name') }} · @endif{{ dfmt($resource->created_at) }}</div></a>
                    @empty
                        <p class="py-4 text-center text-sm text-slate-400">{{ __('Nothing has been shared with you yet.') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <h2 class="font-black">🌟 {{ __('Teacher remarks') }}</h2>
                <div class="mt-2 divide-y divide-slate-100">
                    @forelse ($remarks as $r)
                        <div class="py-3">
                            <div class="flex items-center gap-2"><span class="badge {{ ['praise' => 'bg-green-50 text-green-600', 'concern' => 'bg-red-50 text-red-500', 'general' => 'bg-blue-50 text-brand'][$r->type] }}">{{ __(ucfirst($r->type)) }}</span>@if ($r->rating)<span class="text-xs text-yellow-500">{{ str_repeat('★', $r->rating) }}</span>@endif</div>
                            <p class="mt-1 text-sm">{{ $r->body }}</p>
                            <div class="text-xs text-slate-400">— {{ $r->teacher->displayName() }}, {{ dfmt($r->created_at) }}</div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-sm text-slate-400">{{ __('No remarks yet.') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="card lg:col-span-2">
                <div class="flex items-center justify-between"><h2 class="font-black">📢 {{ __('Latest notices') }}</h2><a href="{{ route('app.notices') }}" class="text-xs font-extrabold text-brand">{{ __('View all') }} →</a></div>
                @include('partials.notice-list', ['notices' => $notices])
            </div>
        </div>
    @endif
@endsection
