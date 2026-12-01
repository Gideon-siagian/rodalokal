@props(['href', 'count' => 0, 'light' => false])
<a href="{{ $href }}" data-bell-count="{{ $count }}" aria-label="Notifikasi{{ $count ? ' ('.$count.' belum dibaca)' : '' }}" @class([
    'relative inline-grid h-9 w-9 place-items-center rounded-full transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/40',
    'text-brand-deep hover:bg-white/70' => ! $light,
    'text-brand-tint hover:bg-white/10' => $light,
])>
    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
    @if ($count)
        <span class="absolute -right-0.5 -top-0.5 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-red-600 px-1 text-[11px] font-bold text-white">{{ $count > 9 ? '9+' : $count }}</span>
    @endif
</a>
