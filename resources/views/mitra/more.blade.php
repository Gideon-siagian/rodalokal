<x-mitra-layout title="Lainnya">
    @php($initials = collect(preg_split('/\s+/', trim($partner->name)))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''))
    @php($row = 'flex min-h-14 items-center gap-3 border-b border-[#EEECE6] px-1 text-[15px] font-medium last:border-0')
    <div class="mx-auto flex max-w-xl flex-col gap-3">
        <div class="card flex items-center gap-3">
            <div class="grid h-12 w-12 flex-shrink-0 place-items-center rounded-xl bg-brand font-semibold text-white">{{ $initials }}</div>
            <div class="min-w-0">
                <div class="truncate text-[15px] font-semibold">{{ $partner->name }}</div>
                <div class="text-[13px] text-muted">{{ $partner->area }} · mitra sejak {{ $partner->since_year }}</div>
                <span class="chip {{ $partner->status->chipClass() }} mt-1">{{ $partner->status->label() }}</span>
            </div>
        </div>

        <div class="card !py-1">
            <a href="{{ route('mitra.earnings') }}" class="{{ $row }}">Pendapatan &amp; pencairan<span class="ml-auto text-muted">{{ rupiah($net) }} ›</span></a>
            <a href="{{ route('mitra.claims.index') }}" class="{{ $row }}">Klaim kerusakan<span class="ml-auto flex items-center gap-2 text-muted">@if ($openClaims)<span class="chip chip-warn">{{ $openClaims }} terbuka</span>@endif ›</span></a>
            <a href="{{ route('mitra.notifications.index') }}" class="{{ $row }}">Notifikasi<span class="ml-auto flex items-center gap-2 text-muted">@if ($unread)<span class="grid h-5 min-w-5 place-items-center rounded-full bg-accent px-1.5 text-[11px] font-bold text-ink">{{ $unread }}</span>@endif ›</span></a>
            <a href="{{ route('mitra.profile.edit') }}" class="{{ $row }}">Profil &amp; lokasi rental<span class="ml-auto text-muted">›</span></a>
            <a href="{{ ($partner->city ? route('search', ['city' => $partner->city->slug]) : route('home')).'#cara' }}" class="{{ $row }}">Cara kerja &amp; aturan<span class="ml-auto text-muted">›</span></a>
        </div>

        <form method="POST" action="{{ route('mitra.logout') }}" class="card !p-0">
            @csrf
            <button class="flex min-h-14 w-full items-center px-4 text-left text-[15px] font-medium text-red-700">Keluar</button>
        </form>
    </div>
</x-mitra-layout>
