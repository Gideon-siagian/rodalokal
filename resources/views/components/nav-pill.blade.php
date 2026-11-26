@props(['href', 'active' => false])
<a href="{{ $href }}" @class([
    'inline-flex items-center gap-1.5 rounded-lg px-3 py-2 font-medium',
    'bg-brand-soft font-semibold text-brand' => $active,
    'text-muted hover:bg-slate-100 hover:text-ink' => ! $active,
])>{{ $slot }}</a>
