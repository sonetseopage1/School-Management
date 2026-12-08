<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head', ['title' => trim($__env->yieldContent('title')).' · '.config('school.name')])
<style>@page { size: A4; margin: 12mm; } @media print { .sheet { box-shadow: none !important; margin: 0 !important; max-width: none !important; } }</style>
</head>
<body class="bg-slate-200 text-ink antialiased print:bg-white">
    <div class="no-print sticky top-0 z-30 flex items-center justify-between gap-2 border-b border-slate-200 bg-white px-4 py-3">
        <a href="javascript:history.length > 1 ? history.back() : window.close()" onclick="history.length > 1 ? history.back() : window.close(); return false;" class="text-sm font-extrabold text-brand">← {{ __('Back') }}</a>
        <div class="flex gap-2">
            @yield('toolbar')
            <button onclick="window.print()" class="btn-primary">🖨️ {{ __('Print / Save PDF') }}</button>
        </div>
    </div>
    <div class="sheet mx-auto my-4 max-w-[210mm] bg-white p-6 shadow-xl sm:p-10">
        @unless (View::hasSection('noletterhead'))
            <div class="mb-5 flex items-center gap-4 border-b-2 border-ink pb-4">
                <x-school-logo class="h-14 w-14"><div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand text-3xl text-white print:border">🎓</div></x-school-logo>
                <div>
                    <div class="text-2xl font-black leading-tight">{{ app()->getLocale() === 'bn' ? config('school.name_bn') : config('school.name') }}</div>
                    <div class="text-xs text-slate-500">{{ app()->getLocale() === 'bn' ? config('school.address_bn') : config('school.address') }} · {{ config('school.phone') }}</div>
                </div>
            </div>
        @endunless
        @yield('content')
    </div>
</body>
</html>
