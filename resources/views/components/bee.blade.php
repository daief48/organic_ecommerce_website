{{-- default size only when the caller gives none, otherwise size-12 would override smaller sizes --}}
<svg {{ $attributes->merge(['class' => preg_match('/(^|\s)(size|w|h)-/', $attributes->get('class', '')) ? '' : 'size-12']) }} viewBox="0 0 64 64" aria-hidden="true">
    <g class="wing"><ellipse cx="25" cy="20" rx="9" ry="14" fill="#fff" fill-opacity=".85" stroke="#c7d1c6" transform="rotate(-28 25 20)"/></g>
    <g class="wing"><ellipse cx="38" cy="19" rx="8" ry="13" fill="#fff" fill-opacity=".85" stroke="#c7d1c6" transform="rotate(18 38 19)"/></g>
    <ellipse cx="32" cy="39" rx="19" ry="13" fill="#efb32c"/>
    <path d="M26 27c-4 7-4 17 0 24M37 26.5c4 7 4 18 0 25" fill="none" stroke="#10301a" stroke-width="5"/>
    <circle cx="51" cy="37" r="8" fill="#10301a"/>
    <circle cx="54" cy="35" r="1.8" fill="#fff"/>
    <path d="m13 39-8 1 8 3Z" fill="#10301a"/>
    <path d="M52 29c1-6 4-8 8-8M47 30c-1-6 0-9 3-11" fill="none" stroke="#10301a" stroke-width="1.6" stroke-linecap="round"/>
</svg>
