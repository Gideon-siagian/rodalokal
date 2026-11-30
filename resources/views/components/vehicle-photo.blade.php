{{-- Foto kendaraan memenuhi wadah (wadah wajib relative + overflow-hidden); tanpa foto, tampil ikon. --}}
@props(['vehicle', 'iconClass' => 'w-1/2'])
@if ($url = $vehicle->photoUrl())
    <img src="{{ $url }}" alt="Foto {{ $vehicle->model }}" loading="lazy" decoding="async" class="absolute inset-0 h-full w-full object-cover transition duration-300 group-hover:scale-105">
@else
    <x-vehicle-icon :vehicle="$vehicle" :class="$iconClass" />
@endif
