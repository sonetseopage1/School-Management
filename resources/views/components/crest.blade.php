{{-- School crest: open book inside a laurel wreath. --}}
<svg {{ $attributes->merge(['class' => 'shrink-0']) }} viewBox="0 0 64 64" fill="none" aria-hidden="true">
    <g fill="#FFD25A">
        @foreach ([[10, 22, -20], [8, 31, -45], [10, 40, -68], [15, 48, -88], [23, 53, -112], [14, 14, 5]] as [$x, $y, $angle])
            <ellipse cx="{{ $x }}" cy="{{ $y }}" rx="2.6" ry="5.4" transform="rotate({{ $angle }} {{ $x }} {{ $y }})" />
            <ellipse cx="{{ 64 - $x }}" cy="{{ $y }}" rx="2.6" ry="5.4" transform="rotate({{ -$angle }} {{ 64 - $x }} {{ $y }})" />
        @endforeach
        <path d="m32 6 2 4.500 4.800.5-3.600 3.200 1 4.800-4.200-2.500-4.200 2.500 1-4.800-3.600-3.200 4.800-.5z" />
    </g>
    <path d="M17 25c6-2 11-1 15 3 4-4 9-5 15-3v18c-6-2-11-1-15 3-4-4-9-5-15-3z" fill="#fff" />
    <path d="M32 28v18M21 30c3-.5 6 0 8 1.500M21 35c3-.5 6 0 8 1.500M43 30c-3-.5-6 0-8 1.500M43 35c-3-.5-6 0-8 1.500" stroke="#0A2A5E" stroke-width="1.6" stroke-linecap="round" />
</svg>
