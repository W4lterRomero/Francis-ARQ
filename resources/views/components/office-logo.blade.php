{{-- White on a black block, as in the title block of the plans. Another office without a drawn logo gets its name in type. --}}
<div {{ $attributes->class(['office-logo']) }} role="img" aria-label="{{ config('office.name') }}, {{ config('office.tagline') }}">
    @if(config('office.name') === 'FRANCIS')
        <svg viewBox="66 100 640 86" fill="none" stroke="currentColor" stroke-width="8.5" aria-hidden="true">
            <path d="M72.5 178V111H124M72.5 143.5H118"/>
            <path d="M164.500 178V111H200a17.500 17.500 0 0 1 0 35H164.500M194 146L220 178"/>
            <path d="M256 178L293.500 111.500L331 178M268 159.500H319"/>
            <path d="M373.500 178V113L432.500 173V107"/>
            <path d="M541 122C534 114 524 111 512 111C491 111 478.500 124 478.500 142.500C478.500 161 491 174.500 512 174.500C524 174.500 534 171 541 163"/>
            <path d="M585.500 107V178"/>
            <path d="M694 122C688 114 677 111 663 111C643 111 632.500 116.500 632.500 126C632.500 137 645 139.500 663 141.500C683 143.700 694 147 694 158.500C694 169.500 682 174.500 663 174.500C647 174.500 635 171 629 162"/>
        </svg>
    @else
        <strong>{{ config('office.name') }}</strong>
    @endif
    <span>{{ config('office.tagline') }}</span>
</div>
