{{-- Small line icons for the checklist categories, drawn for this app. Decorative. --}}
<svg class="cat-icon" viewBox="0 0 24 24" width="28" height="28" aria-hidden="true" focusable="false" fill="none"
     stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
    @switch($key)
        @case('lighting')
            <path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3z"/>
            @break
        @case('visibility')
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>
            @break
        @case('people')
            <circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.2c2.9.4 5 2.8 5 5.8"/>
            @break
        @case('help')
            <path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>
            @break
        @case('signs')
            <path d="M12 3v18M5 6h11l3 3-3 3H5zM8 15h8"/>
            @break
        @case('transport')
            <rect x="5" y="3" width="14" height="14" rx="3"/><path d="M5 11h14M8 17v3M16 17v3"/><circle cx="8.5" cy="14" r=".6"/><circle cx="15.5" cy="14" r=".6"/>
            @break
        @case('sidewalk')
            <path d="M3 20h18M6 20l2-8h8l2 8M10 12V8M14 12V8"/><circle cx="12" cy="5" r="1.6"/>
            @break
        @case('harassment')
            <path d="M12 3l8 3v5c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6z"/><path d="M12 8v5M12 16v.5"/>
            @break
        @default
            <path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/>
    @endswitch
</svg>
