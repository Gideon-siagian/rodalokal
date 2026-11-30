@props(['href', 'active' => false])
<a href="{{ $href }}" @if ($active) aria-current="page" @endif @class([
    'flex items-center justify-between gap-3 whitespace-nowrap rounded-[10px] px-3 py-2.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/60',
    'bg-white text-brand-deep shadow-sm' => $active,
    'text-brand-tint hover:bg-white/10' => ! $active,
])>{{ $slot }}</a>
