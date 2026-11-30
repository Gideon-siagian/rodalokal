@props(['href', 'active' => false])
<a href="{{ $href }}" @if ($active) aria-current="page" @endif @class([
    'inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-2 py-1.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/40',
    'text-brand underline decoration-2 underline-offset-[10px]' => $active,
    'text-brand-deep hover:text-brand' => ! $active,
])>{{ $slot }}</a>
