@props(['vehicle', 'days'])
@php
    $partner = $vehicle->partner;
    $inCompare = in_array($vehicle->id, $compareIds ?? [], true);
    $extra = match (true) {
        $vehicle->delivery_fee === 0 => ['truck', 'Gratis antar'],
        $vehicle->delivery_fee !== null => ['truck', 'Bisa diantar'],
        $vehicle->deposit === 0 => ['wallet', 'Tanpa deposit'],
        default => ['wallet', 'Deposit '.rupiah($vehicle->deposit)],
    };
@endphp
<article id="kendaraan-{{ $vehicle->id }}" class="group relative flex scroll-mt-24 flex-col rounded-2xl p-1.5 transition {{ $vehicle->bookable ? '' : 'opacity-60' }}"
    :class="selected === {{ $vehicle->partner_id }} && 'bg-brand-soft ring-2 ring-brand'">
    <div class="relative grid aspect-[16/11] place-items-center overflow-hidden rounded-[14px] bg-brand-soft/60 text-brand">
        <x-vehicle-photo :vehicle="$vehicle" icon-class="w-1/2" />
        <span class="absolute left-2.5 top-2.5 flex gap-1.5">
            <span class="badge">{{ $vehicle->rentLabel() }}</span>
            @unless ($vehicle->bookable)<span class="badge bg-red-600 text-white">Penuh</span>@endunless
        </span>
        <span class="plate absolute bottom-2.5 left-2.5">{{ $vehicle->maskedPlate() }}</span>
    </div>
    <div class="flex flex-1 flex-col px-1 pt-3">
        <p class="text-xl font-extrabold tabular-nums text-ink">{{ rupiah($vehicle->price_per_day) }} <span class="text-[13px] font-medium text-muted">/hari</span></p>
        <p class="text-xs tabular-nums text-muted">{{ $days }} hari {{ rupiah($vehicle->price_per_day * $days) }}</p>
        <a href="{{ route('vehicles.show', $vehicle) }}" class="mt-0.5 text-[15px] font-bold after:absolute after:inset-0 after:content-['']">{{ $vehicle->model }} · {{ $vehicle->year }}</a>
        <p class="mt-0.5 text-[13px] text-muted">{{ $partner->name }} · {{ $partner->area }} · {{ km($vehicle->distance_km) }}</p>
        <hr class="my-2.5 border-slate-300">
        <div data-card-specs class="flex flex-wrap items-center gap-x-3.5 gap-y-1 text-[12.5px] text-slate-700">
            <span class="inline-flex items-center gap-1.5"><x-icon name="gear" class="h-[15px] w-[15px] text-brand" />{{ $vehicle->transmission }}</span>
            <span class="inline-flex items-center gap-1.5"><x-icon name="users" class="h-[15px] w-[15px] text-brand" />{{ $vehicle->capacity_label }}</span>
            <span class="inline-flex items-center gap-1.5"><x-icon :name="$extra[0]" class="h-[15px] w-[15px] text-brand" />{{ $extra[1] }}</span>
        </div>
        <div class="mt-auto flex items-center justify-between gap-2 pt-2.5">
            <form method="POST" action="{{ route($inCompare ? 'compare.remove' : 'compare.add', $vehicle) }}" class="relative z-10">
                @csrf
                @if ($inCompare) @method('DELETE') @endif
                <button class="-ml-1 inline-flex items-center gap-2 rounded-lg px-1 py-1 text-[12.5px] font-semibold text-slate-700 hover:bg-slate-100" aria-pressed="{{ $inCompare ? 'true' : 'false' }}">
                    <span @class(['grid h-4 w-4 place-items-center rounded border', 'border-brand bg-brand text-white' => $inCompare, 'border-slate-400 bg-white' => ! $inCompare])>
                        @if ($inCompare)<x-icon name="check" class="h-3 w-3" />@endif
                    </span>
                    Bandingkan
                </button>
            </form>
            <span class="text-[12.5px] text-muted"><span class="text-accent">★</span> {{ $partner->ratingLabel() }} ({{ $partner->trips_count }})</span>
        </div>
    </div>
</article>
