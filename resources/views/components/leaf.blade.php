{{-- The leaf from the logo. Colour with text-*, size with class. --}}
{{-- default size only when the caller gives none, otherwise size-6 would override smaller sizes --}}
<svg {{ $attributes->merge(['class' => preg_match('/(^|\s)(size|w|h)-/', $attributes->get('class', '')) ? '' : 'size-6']) }} viewBox="0 0 40 40" aria-hidden="true">
    <path fill="currentColor" d="M4 36C2 18 14 4 36 4 36 26 22 38 4 36Z"/>
    <path fill="none" stroke="#fff" stroke-opacity=".55" stroke-width="1.6" stroke-linecap="round" d="M7 33C14 26 20 19 29 11"/>
</svg>
