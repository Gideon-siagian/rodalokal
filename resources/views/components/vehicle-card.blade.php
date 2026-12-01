@props(['vehicle', 'days'])
@php
    $partner = $vehicle->partner;
    $inCompare = in_array($vehicle->id, $compareIds ?? [], true);
    // Satu label saja di foto: yang paling relevan untuk pelanggan.
    $tag = match (true) {
        $vehicle->delivery_fee === 0 => 'Gratis antar',
        $vehicle->delivery_fee !== null => 'Bisa diantar',
        $vehicle->deposit === 0 => 'Tanpa deposit',
        $vehicle->type !== 'motor' => $vehicle->with_driver ? 'Dengan sopir' : 'Lepas kunci',
        default => null,
    };
    $meta = collect([ucfirst($vehicle->type), $vehicle->transmission, $vehicle->type !== 'motor' ? $vehicle->capacity_label : null, $vehicle->year])->filter()->join(' · ');
    $photo = $vehicle->photoUrl();
@endphp
<article id="kendaraan-{{ $vehicle->id }}" @class([
    'group relative flex scroll-mt-24 flex-col overflow-hidden rounded-2xl bg-white transition',
    'border-2 border-brand' => $inCompare,
    'border border-line' => ! $inCompare,
    'opacity-60' => ! $vehicle->bookable,
]) :class="selected === {{ $vehicle->partner_id }} && 'ring-2 ring-accent'">
    <div @class([
        'relative flex h-[184px] flex-col items-center justify-center gap-1.5 overflow-hidden lg:h-44',
        'bg-[#DCE1E6] text-[#8C99A6]' => $photo,
        'bg-mint text-muted' => ! $photo,
    ])>
        @if ($photo)
            <x-vehicle-photo :vehicle="$vehicle" />
        @else
            <x-vehicle-icon :vehicle="$vehicle" class="w-9 !stroke-[3]" />
            <span class="text-[13px] font-medium">Rental belum mengunggah foto</span>
        @endif
        <span class="absolute left-3 top-3 flex gap-1.5">
            @if ($tag)<span class="inline-flex h-7 items-center rounded-full bg-white px-2.5 text-xs font-semibold text-brand shadow-card">{{ $tag }}</span>@endif
            @unless ($vehicle->bookable)<span class="inline-flex h-7 items-center rounded-full bg-red-600 px-2.5 text-xs font-semibold text-white">Penuh</span>@endunless
        </span>
        <span class="plate absolute bottom-3 left-3">{{ $vehicle->maskedPlate() }}</span>
        <form method="POST" action="{{ route($inCompare ? 'compare.remove' : 'compare.add', $vehicle) }}" class="absolute right-2 top-2 z-10">
            @csrf
            @if ($inCompare) @method('DELETE') @endif
            @if ($inCompare)
                <button aria-pressed="true" aria-label="Hapus {{ $vehicle->model }} dari bandingkan" class="flex h-11 items-center gap-1.5 rounded-full bg-brand pl-2.5 pr-3.5 text-[13px] font-semibold text-white focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30">
                    <x-icon name="check" class="h-[18px] w-[18px] [stroke-width:2.6]" />Dibandingkan
                </button>
            @else
                <button aria-pressed="false" aria-label="Tambah {{ $vehicle->model }} ke bandingkan" class="grid h-11 w-11 place-items-center rounded-full bg-white text-brand shadow-card hover:bg-brand-soft focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30">
                    <x-icon name="cols" class="h-5 w-5 [stroke-width:1.8]" />
                </button>
            @endif
        </form>
    </div>
    <div class="flex flex-1 flex-col gap-1.5 p-4">
        <p data-card-specs class="text-xs font-semibold uppercase leading-4 tracking-[0.06em] text-muted">{{ $meta }}</p>
        <h3 class="text-[17px] font-semibold leading-6"><a href="{{ route('vehicles.show', $vehicle) }}" class="after:absolute after:inset-0 after:content-['']">{{ $vehicle->model }}</a></h3>
        <p class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[13px] leading-[18px] text-muted">
            <span class="font-medium text-ink">{{ $partner->name }}</span>
            <span class="inline-flex items-center gap-0.5 text-ink"><svg class="h-3.5 w-3.5 text-accent" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z"/></svg>{{ $partner->ratingLabel() }}</span>
            <span>({{ $partner->trips_count }}<span class="hidden lg:inline"> sewa</span>) · ±{{ km($vehicle->distance_km) }}</span>
        </p>
        <div class="mt-auto flex items-end justify-between gap-3 border-t border-[#EEECE6] pt-3">
            <div>
                <p class="text-xs leading-4 text-muted">Total {{ $days }} hari</p>
                {{-- Sama dengan PricingService tanpa antar: sewa + biaya layanan, jadi "harga sudah total" memang total yang dibayar. --}}
                <p class="text-xl font-semibold leading-7 tabular-nums text-brand">{{ rupiah($vehicle->price_per_day * $days + (int) config("rodalokal.service_fee.{$vehicle->type}")) }}</p>
            </div>
            <p class="text-right text-xs leading-4 tabular-nums text-muted">{{ rupiah($vehicle->price_per_day) }}/hari<br>{{ $vehicle->deposit === 0 ? 'Tanpa deposit' : 'Deposit '.rupiah($vehicle->deposit) }}</p>
        </div>
    </div>
</article>
