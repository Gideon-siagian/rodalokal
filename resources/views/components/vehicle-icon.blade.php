@props(['vehicle'])
<svg {{ $attributes->merge(['class' => 'h-auto']) }} viewBox="0 0 120 76" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @if ($vehicle->type === 'motor')
        <circle cx="24" cy="56" r="12" /><circle cx="96" cy="56" r="12" />
        <path d="M24 56h22l8-18h24l10 18h8" /><path d="M84 52 74 18h10" /><path d="M46 32h22" stroke-width="7" /><path d="M36 44h14" />
    @elseif ($vehicle->isLarge())
        <path d="M23 58H12V24q0-6 6-6h66l22 20v20H97" /><path d="M41 58h38" /><circle cx="32" cy="58" r="9" /><circle cx="88" cy="58" r="9" />
        <path d="M20 26h18v12H20zM46 26h18v12H46zM72 26h12l10 12H72z" />
    @else
        <path d="M23 56H10V44l14-16h46l18 16h14q6 0 6 6v6H97" /><path d="M41 56h38" /><circle cx="32" cy="56" r="9" /><circle cx="88" cy="56" r="9" />
        <path d="M28 42l8-9h16v9zM60 33h10l10 9H60z" />
    @endif
</svg>
