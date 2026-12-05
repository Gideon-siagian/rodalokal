<x-mitra-layout title="Klaim kerusakan" subtitle="Terbuka dulu, lalu yang selesai 30 hari terakhir" :back="route('mitra.more')">
    <div class="mx-auto flex max-w-3xl flex-col gap-2.5 lg:mx-0">
        @forelse ($claims as $claim)
            @php($hasPhoto = ! empty($claim->photos))
            @if ($hasPhoto)<a href="{{ route('claims.photo', [$claim, 0]) }}" target="_blank" rel="noopener" class="card block">@else<div class="card block">@endif
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="truncate text-[15px] font-semibold">{{ $claim->booking->vehicle->model }} · {{ $claim->booking->code }}</div>
                        <div class="text-[13px] text-muted">{{ $claim->booking->user->name }}</div>
                    </div>
                    <div class="flex-shrink-0 text-[15px] font-semibold text-brand">{{ rupiah($claim->amount) }}</div>
                </div>
                <span class="chip {{ $claim->status->chipClass() }} mt-2">{{ $claim->status->label() }}</span>
                @if ($claim->status === \App\Enums\DamageClaimStatus::Diajukan)
                    <p class="mt-2 text-xs text-muted">Pelanggan menanggapi sebelum {{ $claim->responseDeadline()->translatedFormat('D, j M · H.i') }}</p>
                @elseif (! $claim->status->isOpen())
                    <p class="mt-2 text-xs text-muted">potongan {{ rupiah($claim->approved_amount) }}@if ($claim->admin_note) · {{ $claim->admin_note }}@endif</p>
                @endif
                @if ($hasPhoto)<p class="mt-1 text-xs font-semibold text-brand">Lihat foto bukti ›</p>@endif
            @if ($hasPhoto)</a>@else</div>@endif
        @empty
            <p class="text-sm text-muted">Belum ada klaim kerusakan.</p>
        @endforelse
    </div>
</x-mitra-layout>
