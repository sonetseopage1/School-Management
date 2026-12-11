@props(['top' => 'top-20', 'showErrors' => true])
@php
    $toasts = collect();
    foreach (['ok' => 'ok', 'warn' => 'warn', 'info' => 'info'] as $key => $type) {
        if (session($key)) {
            $toasts->push([$type, session($key)]);
        }
    }
    if ($showErrors) {
        foreach (app('view')->shared('errors')?->all() ?? [] as $message) {
            $toasts->push(['error', $message]);
        }
    }
    $style = [
        'ok' => ['bg-green-600', '✅', 4000],
        'info' => ['bg-brand', 'ℹ️', 5000],
        'warn' => ['bg-yellow-500', '⚠️', 9000],
        'error' => ['bg-red-600', '⚠️', 0],
    ];
@endphp
@if ($toasts->isNotEmpty())
    <div class="no-print pointer-events-none fixed left-1/2 {{ $top }} z-[60] flex w-[calc(100%-2rem)] max-w-md -translate-x-1/2 flex-col gap-2" role="status" aria-live="polite">
        @foreach ($toasts as [$type, $message])
            @php [$color, $icon, $timeout] = $style[$type]; @endphp
            <div data-toast data-timeout="{{ $timeout }}" class="pointer-events-auto flex items-start gap-3 rounded-2xl {{ $color }} px-4 py-3 text-sm font-bold text-white shadow-xl transition duration-500">
                <span class="shrink-0">{{ $icon }}</span>
                <span class="min-w-0 flex-1 break-words">{{ $message }}</span>
                <button type="button" data-toast-close class="shrink-0 rounded-full px-1.5 leading-none opacity-80 hover:opacity-100" aria-label="{{ __('Close') }}">✕</button>
            </div>
        @endforeach
    </div>
@endif
