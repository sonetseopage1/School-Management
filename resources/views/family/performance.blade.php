@extends('layouts.app')
@section('title', __('Performance'))
@section('content')
    @include('partials.child-switch')
    @if (! $student)
        <x-empty icon="🎓" :text="__('No student is linked to this account yet.')" />
    @else
        <div class="card flex items-center gap-4">
            <img src="{{ $student->photoUrl() }}" class="h-16 w-16 rounded-2xl object-cover" alt="">
            <div><div class="text-lg font-black">{{ $student->t('name') }}</div><div class="text-sm text-slate-500">{{ $student->classLabel() }}</div></div>
        </div>

        <div class="mt-5 grid gap-5 lg:grid-cols-2">
            <div class="card">
                <h2 class="font-black">📈 {{ __('Exam performance') }}</h2>
                @if ($trend->isEmpty())
                    <p class="mt-3 text-sm text-slate-400">{{ __('No published results yet.') }}</p>
                @else
                    <div class="mt-4 flex h-48 items-end gap-3">
                        @foreach ($trend as $t)
                            <div class="flex flex-1 flex-col items-center justify-end gap-1">
                                <div class="text-xs font-black">{{ n($t['row']['percent']) }}%</div>
                                <div class="w-full max-w-14 rounded-t-xl {{ $t['row']['passed'] ? 'bg-linear-to-t from-brand to-indigo-400' : 'bg-linear-to-t from-red-500 to-orange-400' }}" style="height: {{ max(4, $t['row']['percent'] * 1.4) }}px"></div>
                                <div class="line-clamp-2 text-center text-[10px] font-bold text-slate-500">{{ $t['exam']->t('name') }}</div>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-4 space-y-1 text-sm">
                        @foreach ($trend as $t)
                            <div class="flex justify-between rounded-xl bg-slate-50 px-3 py-2"><span class="font-bold">{{ $t['exam']->t('name') }}</span><span>GPA {{ n(number_format($t['row']['gpa'], 2)) }} @if ($t['row']['position'])· 🥇 {{ n($t['row']['position']) }}/{{ n($t['size']) }}@endif</span></div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card">
                <h2 class="font-black">✅ {{ __('Attendance (last 6 months)') }}</h2>
                <div class="mt-4 flex h-48 items-end gap-3">
                    @foreach ($months as $m)
                        <div class="flex flex-1 flex-col items-center justify-end gap-1">
                            <div class="text-xs font-black">{{ $m['sum']['total'] ? n($m['sum']['percent']).'%' : '—' }}</div>
                            <div class="w-full max-w-14 rounded-t-xl bg-linear-to-t from-green-500 to-emerald-300" style="height: {{ max(4, $m['sum']['percent'] * 1.4) }}px"></div>
                            <div class="text-[10px] font-bold text-slate-500">{{ __($m['label']) }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4 rounded-2xl bg-green-50 p-3 text-center text-sm font-bold text-green-700">{{ __('Overall attendance') }}: {{ n($overall['percent']) }}% ({{ n($overall['present'] + $overall['late']) }}/{{ n($overall['total']) }} {{ __('days') }})</div>
            </div>

            <div class="card lg:col-span-2">
                <h2 class="font-black">🌟 {{ __('Teacher remarks') }}</h2>
                <div class="mt-2 divide-y divide-slate-100">
                    @forelse ($remarks as $r)
                        <div class="py-3">
                            <span class="badge {{ ['praise' => 'bg-green-50 text-green-600', 'concern' => 'bg-red-50 text-red-500', 'general' => 'bg-blue-50 text-brand'][$r->type] }}">{{ __(ucfirst($r->type)) }}</span> @if ($r->rating)<span class="text-xs text-yellow-500">{{ str_repeat('★', $r->rating) }}</span>@endif
                            <p class="mt-1 text-sm">{{ $r->body }}</p>
                            <div class="text-xs text-slate-400">— {{ $r->teacher->displayName() }}, {{ dfmt($r->created_at) }}</div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-sm text-slate-400">{{ __('No remarks yet.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
@endsection
