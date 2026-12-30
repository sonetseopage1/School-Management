@extends('layouts.app')
@section('title', $examSubject ? __('Send test SMS') : __('Send full result SMS'))
@section('subtitle', $exam->t('name').' · '.$exam->schoolClass->t('name'))
@section('content')
    <x-head :back="route('app.exams.show', $exam)" />

    <div class="no-scrollbar -mx-4 mb-4 flex gap-2 overflow-x-auto px-4 lg:mx-0 lg:px-0">
        <a href="{{ route('app.exams.sms', $exam) }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-extrabold {{ $examSubject ? 'bg-white text-slate-500' : 'bg-brand text-white shadow-md' }}">🏆 {{ __('Full result') }}</a>
        @foreach ($exam->examSubjects as $es)
            <a href="{{ route('app.exams.sms', [$exam, 'subject' => $es->id]) }}" class="shrink-0 rounded-full px-4 py-2 text-sm font-extrabold {{ $examSubject?->id === $es->id ? 'bg-brand text-white shadow-md' : 'bg-white text-slate-500' }}">📝 {{ $es->subject->t('name') }}</a>
        @endforeach
    </div>

    @unless ($configured)
        <div class="card mb-5 !border-red-200 !bg-red-50 text-sm font-bold text-red-700">⚠️ {{ __('SMS is not set up. Add SMS_API_KEY to the .env file.') }}</div>
    @endunless

    @unless ($published)
        <div class="card mb-5 !border-yellow-200 !bg-yellow-50 text-sm font-bold text-yellow-800">🔒 {{ __('This result is not published yet, so the SMS will not carry the result link. Publish it first, then send the SMS.') }}</div>
    @endunless

    <div class="card flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="font-black">📱 {{ __(':n messages waiting', ['n' => n($pending)]) }}</div>
            <div class="text-sm text-slate-500">{{ __('Each student and each guardian gets one SMS. A number used by both gets only one. At most :b are sent per click.', ['b' => n(40)]) }}</div>
        </div>
        <form id="smsForm" method="POST" action="{{ route('app.exams.sms.send', $exam) }}" class="flex flex-wrap items-center gap-3" data-confirm="{{ __('Send the SMS now? This uses your SMS balance.') }}">
            @csrf
            <input type="hidden" name="selection" value="1">
            @if ($examSubject)<input type="hidden" name="subject" value="{{ $examSubject->id }}">@endif
            @if ($after !== null)<input type="hidden" name="after" value="{{ $after }}">@endif
            <span class="text-sm font-bold text-slate-500">{{ __('Selected') }}: <span id="smsCount">0</span></span>
            <button class="btn-primary" @disabled(! $configured || ! $items->count() || ($after !== null && ! $pending))>📤 {{ __('Send SMS') }}</button>
        </form>
    </div>

    <div class="mt-3 flex items-center gap-2 px-1">
        <label class="flex items-center gap-2 text-sm font-bold"><input type="checkbox" id="smsAll" class="h-4 w-4" checked> {{ __('Select all') }}</label>
    </div>

    <div class="mt-2 grid gap-3 lg:grid-cols-2">
        @forelse ($items->groupBy(fn ($item) => $item['student']->id) as $group)
            @php($student = $group->first()['student'])
            <div class="card !p-0 overflow-hidden">
                <div class="flex items-center gap-3 bg-slate-50 p-3">
                    <input type="checkbox" class="sms-group h-4 w-4" title="{{ __('Select all') }}">
                    <div class="font-black"><a href="{{ route('app.students.show', $student) }}" class="hover:text-brand hover:underline">{{ $student->t('name') }}</a>@if ($student->roll) <span class="text-xs font-bold text-slate-400">· {{ __('Roll') }} {{ n($student->roll) }}</span>@endif</div>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach ($group->sortBy(fn ($item) => $item['recipient'] === 'guardian' ? 1 : 0) as $item)
                        <label class="flex items-center gap-3 p-3">
                            <input type="checkbox" name="pick[]" form="smsForm" value="{{ $student->id }}|{{ $item['recipient'] }}" class="sms-pick h-4 w-4" @checked(! $item['sent'])>
                            <div class="min-w-0 flex-1">
                                <span class="badge bg-slate-100 text-slate-600">{{ $item['recipient'] === 'guardian' ? __('Guardian') : __('Student') }}</span>
                                @if ($item['recipient'] === 'guardian' && $student->guardian)
                                    <a href="{{ route('app.users.edit', $student->guardian) }}" class="ml-1 text-sm font-bold hover:text-brand hover:underline">{{ $student->guardian->t('name') }}</a>
                                @endif
                                <div class="mt-0.5 text-xs text-slate-500">{{ $item['phone'] }}</div>
                            </div>
                            @if ($item['sent'])
                                <span class="badge bg-green-50 text-green-600">✅ {{ __('Sent') }}</span>
                            @elseif ($item['failed'])
                                <span class="badge bg-red-50 text-red-600">❌ {{ __('Not delivered') }}</span>
                            @else
                                <span class="badge bg-yellow-50 text-yellow-700">⏳ {{ __('Waiting') }}</span>
                            @endif
                        </label>
                    @endforeach
                </div>
                <div class="border-t border-slate-100 p-3 text-xs text-slate-600">{{ $group->first()['message'] }}</div>
            </div>
        @empty
            <div class="card p-6 text-center text-slate-400 lg:col-span-2">{{ __('No marks entered yet, or no phone numbers found.') }}</div>
        @endforelse
    </div>
    </div>

    @if ($withoutPhone->count())
        <div class="card mt-5 !border-yellow-200 !bg-yellow-50 text-sm">
            <div class="font-black">📵 {{ __('No phone number for these students:') }}</div>
            <p class="mt-1 text-slate-600">{{ $withoutPhone->map(fn ($s) => $s->t('name'))->join(', ') }}</p>
        </div>
    @endif

    <script>
        (function () {
            var all = document.getElementById('smsAll'), count = document.getElementById('smsCount');
            var picks = Array.prototype.slice.call(document.querySelectorAll('.sms-pick'));
            function refresh() {
                var n = picks.filter(function (c) { return c.checked; }).length;
                if (count) { count.textContent = n; }
                document.querySelectorAll(".sms-group").forEach(function (g) {
                var kids = g.closest(".card").querySelectorAll(".sms-pick");
                g.checked = kids.length > 0 && Array.prototype.every.call(kids, function (c) { return c.checked; });
            });
            if (all) { all.checked = n === picks.length && n > 0; }
            }
            if (all) { all.addEventListener('change', function () { picks.forEach(function (c) { c.checked = all.checked; }); refresh(); }); }
            document.querySelectorAll(".sms-group").forEach(function (g) {
                g.addEventListener("change", function () { g.closest(".card").querySelectorAll(".sms-pick").forEach(function (c) { c.checked = g.checked; }); refresh(); });
            });
            picks.forEach(function (c) { c.addEventListener('change', refresh); });
            refresh();
        })();
    </script>
@endsection
