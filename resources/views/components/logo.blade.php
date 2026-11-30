@props(['light' => false])
<span data-logo="rodalokal" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="grid h-[34px] w-[34px] shrink-0 place-items-center rounded-[10px] bg-brand">
        <svg class="h-5 w-5" viewBox="0 0 32 32" fill="none" stroke="#fff" stroke-width="3" aria-hidden="true">
            <circle cx="16" cy="16" r="12.5" />
            <circle cx="16" cy="16" r="3" fill="#fff" />
            <path d="M16 3.5V13M16 19v9.5M3.5 16H13M19 16h9.5" stroke-width="2.2" />
        </svg>
    </span>
    <span @class(['text-[21px] font-bold tracking-tight', 'text-brand-deep' => ! $light, 'text-white' => $light])>rodalokal</span>
</span>
