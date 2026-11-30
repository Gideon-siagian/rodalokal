@props(['href', 'active' => false])
<a href="{{ $href }}" @if ($active) aria-current="page" @endif @class([
    'flex items-center justify-between gap-3 whitespace-nowrap rounded-[10px] px-3 py-2.5 text-sm font-semibold text-brand-deep transition',
    'bg-white shadow-sm' => $active,
    'hover:bg-white/60' => ! $active,
])>{{ $slot }}</a>
