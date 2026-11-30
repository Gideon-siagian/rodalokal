@props(['vehicle', 'days'])
@php
    $partner = $vehicle->partner;
    $inCompare = in_array($vehicle->id, $compareIds ?? [], true);
@endphp
<article id="kendaraan-{{ $vehicle->id }}"
    class="relative flex scroll-mt-24 flex-col overflow-hidden rounded-2xl border border-line bg-white shadow-soft transition hover:-translate-y-0.5 hover:border-brand {{ $vehicle->bookable ? '' : 'opacity-60' }}"
    :class="selected === {{ $vehicle->partner_id }} && 'ring-2 ring-brand border-brand'">
    <div class="relative grid aspect-[16/9] place-items-center overflow-hidden bg-brand-soft/60 text-brand">
        <x-vehicle-photo :vehicle="$vehicle" icon-class="w-1/2" />
        <span class="plate absolute bottom-2.5 left-2.5">{{ $vehicle->maskedPlate() }}</span>
        <span class="absolute right-2.5 top-2.5 flex flex-wrap justify-end gap-1.5">
            @unless ($vehicle->bookable)<span class="chip chip-bad">Penuh</span>@endunless
            <span class="chip">{{ $vehicle->rentLabel() }}</span>
        </span>
    </div>
    <div class="flex flex-1 flex-col gap-1.5 p-4">
        <a href="{{ route('vehicles.show', $vehicle) }}" class="font-bold after:absolute after:inset-0 after:content-['']">
            {{ $vehicle->model }} <span class="text-sm font-medium text-muted">{{ $vehicle->year }}</span>
        </a>
        <p class="flex flex-wrap items-center gap-1.5 text-sm text-muted">
            <x-icon name="shield" class="text-emerald-600" /> {{ $partner->name }} ·
            <span class="text-accent">★</span><b class="text-ink">{{ $partner->ratingLabel() }}</b> ({{ $partner->trips_count }})
        </p>
        <p class="flex items-center gap-1.5 text-sm text-muted">
            <x-icon name="pin" /> {{ km($vehicle->distance_km) }} dari {{ $vehicle->city->center_label }} · {{ $partner->area }}
        </p>
        <div class="flex flex-wrap gap-1.5">
            @foreach (array_filter([
                $vehicle->transmission,
                $vehicle->capacity_label,
                $vehicle->deposit === 0 ? 'Tanpa deposit' : null,
                $vehicle->delivery_fee === 0 ? 'Gratis antar' : ($vehicle->delivery_fee ? 'Bisa diantar' : null),
            ]) as $spec)
                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs text-muted">{{ $spec }}</span>
            @endforeach
        </div>
        <div class="mt-auto flex items-baseline justify-between gap-2 border-t border-line pt-2">
            <span><b class="text-lg tabular-nums">{{ rupiah($vehicle->price_per_day) }}</b><span class="text-sm text-muted"> /hari</span></span>
            <span class="text-sm tabular-nums text-muted">{{ $days }} hari {{ rupiah($vehicle->price_per_day * $days) }}</span>
        </div>
        <div class="flex items-center justify-between gap-2">
            <form method="POST" action="{{ route($inCompare ? 'compare.remove' : 'compare.add', $vehicle) }}" class="relative z-10">
                @csrf
                @if ($inCompare) @method('DELETE') @endif
                <button class="inline-flex items-center gap-2 rounded-lg py-1 pl-1 pr-2 text-sm font-medium hover:bg-slate-100" aria-pressed="{{ $inCompare ? 'true' : 'false' }}">
                    <span @class(['grid h-4 w-4 place-items-center rounded border', 'border-brand bg-brand text-white' => $inCompare, 'border-slate-400' => ! $inCompare])>
                        @if ($inCompare)<x-icon name="check" class="h-3 w-3" />@endif
                    </span>
                    Bandingkan
                </button>
            </form>
            <span class="text-sm font-semibold text-brand">Lihat detail →</span>
        </div>
    </div>
</article>
