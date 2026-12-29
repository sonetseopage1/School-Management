{{-- Line icons. Accepts the emoji used in navigation and stats; anything unmapped is printed as is. --}}
@props(['name'])
@php
    $paths = [
        '🏠' => '<path d="M3 11 12 3l9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
        '🎓' => '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11.5V17c3.5 2.5 8.500 2.500 12 0v-5.500"/><path d="M22 9v6"/>',
        '✅' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        '📝' => '<path d="M5 3h10l4 4v14H5z"/><path d="M9 12h6M9 16h6M9 8h3"/>',
        '👥' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.500 20c.5-4 3-6 6.5-6s6 2 6.5 6"/><path d="M16 5a3.500 3.500 0 0 1 0 6.5M18 14c2 .8 3.2 2.800 3.500 6"/>',
        '🏫' => '<path d="M3 21h18M5 21V9l7-5 7 5v12"/><path d="M10 21v-5h4v5"/><circle cx="12" cy="11" r="1.5"/>',
        '⬆️' => '<path d="M12 20V4M5 11l7-7 7 7"/>',
        '❓' => '<circle cx="12" cy="12" r="9"/><path d="M9.500 9.500a2.500 2.500 0 1 1 3.500 2.300c-.7.3-1 .9-1 1.700"/><path d="M12 17h.01"/>',
        '📄' => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/>',
        '🪪' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-2 5.500-2 6 0M14 10h4M14 14h3"/>',
        '📢' => '<path d="M3 10v4h4l10 5V5L7 10z"/><path d="M20 9v6M7 14l1 6h3l-1-5"/>',
        '📒' => '<path d="M5 4a2 2 0 0 1 2-2h12v18H7a2 2 0 0 0-2 2z"/><path d="M5 22V4M9 7h6"/>',
        '💌' => '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 12h5"/>',
        '💰' => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M16 15h2"/>',
        '🧾' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
        '🖼️' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.5"/><path d="m4 18 5-5 4 4 3-3 4 4"/>',
        '🙋' => '<circle cx="12" cy="12" r="9"/><path d="M9.500 9.500a2.500 2.500 0 1 1 3.500 2.300c-.7.3-1 .9-1 1.700"/><path d="M12 17h.01"/>',
        '💬' => '<path d="M21 11.500a8.500 8.500 0 0 1-12.500 7.500L3 21l2-5.500A8.500 8.500 0 1 1 21 11.500z"/>',
        '✉️' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        '⚙️' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.900 4.900 7 7M17 17l2.100 2.100M19.100 4.900 17 7M7 17l-2.100 2.100"/>',
        '🏆' => '<path d="M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M7 6H3v1a4 4 0 0 0 4 4M17 6h4v1a4 4 0 0 1-4 4M12 14v4M8 21h8M9 18h6"/>',
        '📈' => '<path d="M4 4v16h16"/><path d="m7 15 4-5 3 3 5-6"/>',
        '👩‍🏫' => '<path d="M3 4h18v11H3z"/><path d="M12 15v3M8 21l4-3 4 3M7 8h6M7 11h4"/>',
        '👨‍👩‍👧' => '<circle cx="8" cy="7" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M2.500 20c.3-4 2.500-6.5 5.500-6.5s5.200 2.500 5.500 6.500M14 20c.2-3 1.300-5 3-5s3.2 2 3.5 5"/>',
        '🛡️' => '<path d="M12 3 4 6v6c0 5 3.500 8 8 9 4.500-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        '🔐' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        '🔔' => '<path d="M6 16V10a6 6 0 0 1 12 0v6l2 2H4z"/><path d="M10 21h4"/>',
        '☰' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        '🌐' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
        '🚪' => '<path d="M10 4H5v16h5M14 8l4 4-4 4M18 12H9"/>',
        '🔬' => '<path d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 2 3h10a2 2 0 0 0 2-3l-5-9V3"/><path d="M7.500 15h9"/>',
        '💻' => '<rect x="4" y="5" width="16" height="11" rx="1.5"/><path d="M2 19h20"/>',
        '📚' => '<path d="M4 4h4v16H4zM10 4h4v16h-4z"/><path d="m16 5 3.500-1 3 15-3.500 1z"/>',
        '📊' => '<path d="M4 20h16M7 20v-8M12 20V5M17 20v-11"/>',
        '🤝' => '<path d="M12 20.500 4.500 13a4.500 4.500 0 0 1 6.500-6.200l1 1 1-1a4.500 4.500 0 0 1 6.500 6.200z"/>',
        '🎖️' => '<circle cx="12" cy="9" r="6"/><path d="m12 6 1 2 2 .3-1.5 1.5.4 2.2-1.9-1-1.9 1 .4-2.2L9 8.300l2-.3zM8.500 14 7 22l5-3 5 3-1.5-8"/>',
        '⭐' => '<path d="m12 3 2.700 5.700 6.300.8-4.600 4.3 1.200 6.2-5.600-3.1L6.400 20l1.2-6.200L3 9.500l6.300-.8z"/>',
        '🌄' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="15.500" cy="9.500" r="2"/><path d="m3 17 6-6 7 9"/>',
        '🛠️' => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
        '🏢' => '<path d="M4 21V4a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v17"/><path d="M15 9h4a1 1 0 0 1 1 1v11M2 21h20"/><path d="M8 7h2M8 11h2M8 15h2M17.500 13v.01M17.500 17v.01"/>',
        '📱' => '<rect x="7" y="2" width="10" height="20" rx="2.500"/><path d="M11 18.500h2"/>',
        '📍' => '<path d="M12 21c-4.500-5-7-8-7-11.500a7 7 0 0 1 14 0C19 13 16.500 16 12 21z"/><circle cx="12" cy="9.500" r="2.500"/>',
        '➕' => '<path d="M12 5v14M5 12h14"/>',
        '📞' => '<path d="M5 3h4l2 5-2.500 1.500a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
    ];
@endphp
@if (isset($paths[$name]))
    <svg {{ $attributes->merge(['class' => 'inline-block h-[1em] w-[1em] shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] !!}</svg>
@else
    <span {{ $attributes }}>{{ $name }}</span>
@endif
