{{-- The uploaded school logo; the slot is the built-in mark used until one is uploaded. --}}
@if (config('school.logo'))
    <img src="{{ media(config('school.logo')) }}" alt="{{ config('school.name') }}" {{ $attributes->merge(['class' => 'shrink-0 object-contain']) }}>
@else
    {{ $slot }}
@endif
