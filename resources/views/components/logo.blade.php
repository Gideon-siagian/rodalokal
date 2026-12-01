@props(['light' => false, 'pin' => 'h-9', 'text' => 'text-[24px]'])
{{-- Logo Roda Lokal: pin peta berisi roda, tulisan "roda" (Sora 800) + "lokal" (Sora 600, jingga). --}}
<span data-logo="rodalokal" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    <svg class="{{ $pin }} w-auto shrink-0" viewBox="21 9 78 106" aria-hidden="true">
        @if ($light)
            {{-- Versi gelap: pin putih, muka roda berlubang agar latar terlihat. --}}
            <path d="M60,114 L28.93,69.88 A38,38 0 1,1 91.07,69.88 Z M84,48 A24,24 0 1,0 36,48 A24,24 0 1,0 84,48 Z" fill="#FFFFFF" fill-rule="evenodd" />
        @else
            <path d="M60,114 L28.93,69.88 A38,38 0 1,1 91.07,69.88 Z" fill="#16324F" />
            <circle cx="60" cy="48" r="24" fill="#FFFFFF" />
        @endif
        <g stroke="{{ $light ? '#FFFFFF' : '#16324F' }}" stroke-width="5">
            <line x1="60" y1="40" x2="60" y2="23" />
            <line x1="67.61" y1="45.53" x2="83.78" y2="40.27" />
            <line x1="64.70" y1="54.47" x2="74.69" y2="68.22" />
            <line x1="55.30" y1="54.47" x2="45.31" y2="68.22" />
            <line x1="52.39" y1="45.53" x2="36.22" y2="40.27" />
        </g>
        <circle cx="60" cy="48" r="9" fill="#F26B1D" />
    </svg>
    <span class="font-logo {{ $text }} leading-none tracking-[-0.04em]"><span @class(['font-extrabold', 'text-brand' => ! $light, 'text-white' => $light])>roda</span><span class="font-semibold text-accent">lokal</span></span>
</span>
