@extends('layouts.app')
@section('title', __('Send result SMS'))
@section('subtitle', $exam->t('name').' · '.$exam->schoolClass->t('name'))
@section('content')
    <x-head :back="route('app.exams.show', $exam)" />

    @unless ($configured)
        <div class="card mb-5 !border-red-200 !bg-red-50 text-sm font-bold text-red-700">⚠️ {{ __('SMS is not set up. Add SMS_API_KEY to the .env file.') }}</div>
    @endunless

    <div class="card flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="font-black">📱 {{ __(':n messages waiting', ['n' => n($pending)]) }}</div>
            <div class="text-sm text-slate-500">{{ __('Each student and each guardian gets one SMS. A number used by both gets only one. At most :b are sent per click.', ['b' => n(40)]) }}</div>
        </div>
        <form method="POST" action="{{ route('app.exams.sms.send', $exam) }}" class="flex flex-wrap items-center gap-3" data-confirm="{{ __('Send the SMS now? This uses your SMS balance.') }}">
            @csrf
            @if ($after !== null)<input type="hidden" name="after" value="{{ $after }}">@endif
            @if ($after === null && $items->where('sent', true)->count())
                <label class="flex items-center gap-2 text-sm font-bold"><input type="checkbox" name="resend" value="1"> {{ __('Send again to everyone') }}</label>
            @endif
            <button class="btn-primary" @disabled(! $configured || ! $items->count() || ($after !== null && ! $pending))>📤 {{ __('Send SMS') }}</button>
        </form>
    </div>

    <div class="card mt-5 overflow-x-auto !p-0">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs font-black uppercase text-slate-500">
                <tr><th class="p-3">{{ __('Student') }}</th><th class="p-3">{{ __('To') }}</th><th class="p-3">{{ __('Message') }}</th><th class="p-3">{{ __('Status') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $item)
                    <tr>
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
                    <tr><td colspan="4" class="p-6 text-center text-slate-400">{{ __('No marks entered yet, or no phone numbers found.') }}</td></tr>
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
@endsection
