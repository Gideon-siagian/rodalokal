@props(['href', 'active' => false])
<a href="{{ $href }}" @if ($active) aria-current="page" @endif @class([
    'flex min-h-11 items-center gap-2.5 rounded-[10px] px-3 text-[15px] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/40',
    'bg-brand-soft font-semibold text-brand' => $active,
    'font-medium text-ink hover:bg-mint' => ! $active,
])>{{ $slot }}</a>
