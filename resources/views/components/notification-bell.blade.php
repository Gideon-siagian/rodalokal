@props(['href', 'count' => 0, 'light' => false])
<a href="{{ $href }}" data-bell-count="{{ $count }}" aria-label="Notifikasi{{ $count ? ' ('.$count.' belum dibaca)' : '' }}" @class([
    'relative inline-grid h-11 w-11 place-items-center rounded-full transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/40',
    'text-brand hover:bg-brand-soft' => ! $light,
    'text-brand-tint hover:bg-white/10' => $light,
])>
    <svg class="h-[22px] w-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15z"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
    @if ($count)
        <span class="absolute right-[5px] top-1.5 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-accent px-1 text-[11px] font-bold text-ink">{{ $count > 9 ? '9+' : $count }}</span>
    @endif
</a>
