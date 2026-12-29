<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ?? config('school.name') }}</title>
<meta name="description" content="{{ $description ?? __('A modern school and college from Class Six to HSC, with online attendance, results and guardian communication.') }}">
<meta name="theme-color" content="#17315C">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="{{ config('school.short_name') }}">
<link rel="manifest" href="{{ route('manifest') }}">
<link rel="icon" href="{{ media(config('school.logo'), asset('icon.svg')) }}">
<link rel="apple-touch-icon" href="{{ media(config('school.logo'), asset('icon.svg')) }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Caveat:wght@700&family=Inter:wght@400;500;600;700;800&family=EB+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,700&family=Noto+Serif+Bengali:wght@600;700&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">
@php
    $cropText = [
        'title' => __('Adjust photo'),
        'hint' => __('Drag to move · scroll, pinch or use the slider to zoom'),
        'replace' => __('Replace'),
        'reset' => __('Fit'),
        'apply' => __('Use photo'),
    ];
@endphp
<script>window.__cropText = {!! json_encode($cropText, JSON_UNESCAPED_UNICODE) !!};</script>
@auth<meta name="auth-user" content="{{ auth()->id() }}">@endauth
@vite(['resources/css/app.css', 'resources/js/app.js'])
