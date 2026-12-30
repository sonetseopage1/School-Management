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
            @if ($after === null && $items->where('sent', true)->count())
                <label class="flex items-center gap-2 text-sm font-bold"><input type="checkbox" name="resend" value="1"> {{ __('Send again to everyone') }}</label>
            @endif
            <span class="text-sm font-bold text-slate-500">{{ __('Selected') }}: <span id="smsCount">0</span></span>
            <button class="btn-primary" @disabled(! $configured || ! $items->count() || ($after !== null && ! $pending))>📤 {{ __('Send SMS') }}</button>
        </form>
    </div>

    <div class="card mt-5 overflow-x-auto !p-0">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs font-black uppercase text-slate-500">
                <tr><th class="w-10 p-3"><input type="checkbox" id="smsAll" class="h-4 w-4" title="{{ __('Select all') }}" checked></th><th class="p-3">{{ __('Student') }}</th><th class="p-3">{{ __('To') }}</th><th class="p-3">{{ __('Message') }}</th><th class="p-3">{{ __('Status') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $item)
                    <tr>
                        <td class="p-3"><input type="checkbox" name="pick[]" form="smsForm" value="{{ $item['student']->id }}|{{ $item['recipient'] }}" class="sms-pick h-4 w-4" @checked(! $item['sent'])></td>
                        <td class="p-3 font-bold">{{ $item['student']->t('name') }}</td>
                        <td class="p-3"><span class="badge bg-slate-100 text-slate-600">{{ $item['recipient'] === 'guardian' ? __('Guardian') : __('Student') }}</span><div class="mt-1 text-xs text-slate-500">{{ $item['phone'] }}</div></td>
                        <td class="p-3 text-xs text-slate-600">{{ $item['message'] }}</td>
                        <td class="p-3">
                            @if ($item['sent'])
                                <span class="badge bg-green-50 text-green-600">✅ {{ __('Sent') }}</span>
                            @elseif ($item['failed'])
                                <span class="badge bg-red-50 text-red-600">❌ {{ __('Not delivered') }}</span>
                            @else
                                <span class="badge bg-yellow-50 text-yellow-700">⏳ {{ __('Waiting') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-slate-400">{{ __('No marks entered yet, or no phone numbers found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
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
                if (all) { all.checked = n === picks.length && n > 0; }
            }
            if (all) { all.addEventListener('change', function () { picks.forEach(function (c) { c.checked = all.checked; }); refresh(); }); }
            picks.forEach(function (c) { c.addEventListener('change', refresh); });
            refresh();
        })();
    </script>
@endsection
