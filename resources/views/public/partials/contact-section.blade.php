@php($bn = app()->getLocale() === 'bn')
<section id="contact" class="scroll-mt-20 py-14">
    <div class="mx-auto grid max-w-6xl gap-12 px-5 lg:grid-cols-2 lg:px-8">
        <div>
            <div class="eyebrow">{{ __("We'd love to hear from you") }}</div>
            <{{ $heading ?? 'h2' }} class="mt-3 text-4xl font-extrabold text-brand">{{ __("Let's start a conversation") }}</{{ $heading ?? 'h2' }}>
            <p class="mt-4 max-w-lg leading-7 text-slate-500">{{ __('Have a question about admissions, classes or school facilities? Send us a message.') }}</p>
            <div class="mt-8 space-y-5">
                @foreach ([
                    ['📍', 'Visit our campus', $bn ? config('school.address_bn') : config('school.address')],
                    ['📞', 'Call the school office', config('school.phone')],
                    ['✉️', 'Email us', config('school.email')],
                ] as [$icon, $title, $value])
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-xl text-brand"><x-icon :name="$icon" /></div>
                        <div><div class="font-black">{{ __($title) }}</div><div class="mt-1 text-sm text-slate-500">{{ $value }}</div></div>
                    </div>
                @endforeach
            </div>
        </div>
        @include('public.partials.contact-form')
    </div>
</section>
