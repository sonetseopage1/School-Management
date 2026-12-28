@props(['top' => '4.5rem', 'showErrors' => true])
@php
    $toasts = collect();
    foreach (['ok', 'warn', 'info'] as $type) {
        if (session($type)) {
            $toasts->push(['type' => $type, 'message' => session($type)]);
        }
    }
    if ($showErrors) {
        $errors = collect(app('view')->shared('errors')?->all() ?? []);
        if ($errors->isNotEmpty()) {
            $toasts->push(['type' => 'error', 'messages' => $errors->values()->all()]);
        }
    }
@endphp
@if ($toasts->isNotEmpty())
    {{-- Shown by resources/js/app.js with SweetAlert2 toasts --}}
    <script type="application/json" id="flash-toasts" data-offset="{{ $top }}">{!! json_encode($toasts->values(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
