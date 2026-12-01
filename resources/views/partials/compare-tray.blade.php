@php
    $onSearch = request()->routeIs('search');
    $removeUrls = $items->map(fn ($v) => route('compare.remove', $v))->values();
@endphp
<div class="h-24" aria-hidden="true"></div>
{{-- Di halaman kendaraan (ponsel) bar "Pesan" menempel di bawah (±90 px): bar bandingkan diangkat di atasnya. --}}
<div class="pointer-events-none fixed inset-x-0 z-[1100] px-3 {{ request()->routeIs('vehicles.show') ? 'max-lg:bottom-[98px] bottom-0 pb-4 max-lg:pb-0' : 'bottom-0 pb-[max(1rem,env(safe-area-inset-bottom))]' }}">
    <div class="mx-auto max-w-[1232px] lg:px-6">
        <div class="pointer-events-auto flex items-center gap-2.5 rounded-2xl bg-brand-deep py-2.5 pl-4 pr-2.5 text-white shadow-hero lg:gap-4 lg:pl-5 lg:pr-3 {{ $onSearch ? 'lg:max-w-[800px]' : '' }}"
            x-data="{ busy: false, async clear() {
                this.busy = true;
                const token = document.querySelector('meta[name=csrf-token]')?.content ?? '';
                try {
                    for (const url of @js($removeUrls)) {
                        await fetch(url, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': token }, credentials: 'same-origin' });
                    }
                } finally {
                    window.location.reload();
                }
            } }">
            <x-icon name="cols" class="hidden h-[22px] w-[22px] [stroke-width:1.8] lg:block" />
            <p class="min-w-0 flex-1 text-sm leading-5 lg:truncate lg:text-[15px] lg:leading-[22px]">
                <b class="font-semibold">{{ $items->count() }}<span class="hidden lg:inline"> dari 3</span> dipilih</b>
                <span class="hidden text-[#C5D3E3] lg:inline">· {{ $items->map(fn ($v) => $v->model)->join(', ') }}</span>
                <span class="block text-xs leading-4 text-[#C5D3E3] lg:hidden">{{ $items->count() >= 2 ? 'Maks. 3 kendaraan' : 'Pilih minimal 2 kendaraan' }}</span>
            </p>
            <button type="button" @click="clear()" :disabled="busy" class="hidden h-11 rounded-[10px] px-3.5 text-sm font-semibold text-white hover:bg-white/10 focus:outline-none focus-visible:ring-4 focus-visible:ring-white/30 disabled:opacity-50 lg:block">Kosongkan</button>
            @if ($items->count() >= 2)
                <a href="{{ route('compare.index') }}" class="btn-accent whitespace-nowrap !px-[18px] font-bold lg:!px-5">Bandingkan</a>
            @else
                <span class="btn-accent pointer-events-none whitespace-nowrap !px-[18px] font-bold opacity-60 lg:!px-5" aria-disabled="true">Bandingkan</span>
            @endif
        </div>
    </div>
</div>
