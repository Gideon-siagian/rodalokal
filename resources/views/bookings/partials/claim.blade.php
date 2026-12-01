@use('App\Enums\DamageClaimStatus')
@php
    $open = $claim->status === DamageClaimStatus::Diajukan;
@endphp
<section id="klaim" aria-labelledby="klaim-judul" @class([
    'grid scroll-mt-20 gap-3 rounded-2xl p-3.5 text-sm leading-5 lg:scroll-mt-28',
    'border-[1.5px] border-[#FCD34D] bg-[#FFFBEB]' => $open,
    'border border-line bg-white' => ! $open,
])>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="klaim-judul" class="text-base leading-6">Klaim kerusakan dari {{ $booking->partner->name }}</h2>
        <span class="chip {{ $claim->status->chipClass() }}">{{ $claim->status->label() }}</span>
    </div>
    <p class="text-[15px] leading-[22px]"><b class="font-semibold">{{ rupiah($claim->amount) }}</b> <span class="text-muted">dari deposit {{ rupiah($booking->deposit) }}</span> · {{ $claim->description }}</p>
    @if ($claim->photos)
        <div class="grid grid-cols-3 gap-2">
            @foreach ($claim->photos as $i => $path)
                <a href="{{ route('claims.photo', [$claim, $i]) }}" target="_blank" rel="noopener" class="block h-20 overflow-hidden rounded-[10px] border border-line bg-white focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30">
                    <img src="{{ route('claims.photo', [$claim, $i]) }}" alt="Foto bukti {{ $i + 1 }}" class="h-full w-full object-cover">
                </a>
            @endforeach
        </div>
    @endif

    @if ($open)
        <p class="text-xs leading-[17px] text-[#92400E]">Tanggapi sebelum {{ $claim->responseDeadline()->translatedFormat('j M H.i') }}. Bila tidak ditanggapi, potongan dianggap diterima.</p>
        <div class="grid gap-3 sm:grid-cols-2">
            <form method="POST" action="{{ route('claims.respond', [$booking, 'terima']) }}" onsubmit="return confirm(@js('Terima potongan deposit '.rupiah($claim->amount).'?'))">
                @csrf
                <button class="btn h-12 w-full">Terima potongan</button>
            </form>
            @if (now()->greaterThan($claim->responseDeadline()))
                <p class="text-muted">Batas waktu menanggapi sudah lewat; klaim akan diterima otomatis.</p>
            @else
                <form method="POST" action="{{ route('claims.respond', [$booking, 'bantah']) }}" class="grid gap-2">
                    @csrf
                    <label for="claim-note" class="field-label !mb-0">Alasan bantahan</label>
                    <textarea id="claim-note" name="note" rows="3" maxlength="500" required class="input" placeholder="mis. Kerusakan itu sudah ada saat serah terima">{{ old('note') }}</textarea>
                    <x-input-error :messages="$errors->get('note')" />
                    <button class="btn-danger h-12 w-full">Bantah klaim</button>
                </form>
            @endif
        </div>
    @else
        @if ($claim->customer_note)
            <p><span class="text-muted">Bantahanmu:</span> {{ $claim->customer_note }}</p>
        @endif
        @if ($claim->status === DamageClaimStatus::Dibantah)
            <p class="rounded-[10px] bg-brand-soft p-3 text-[13px] leading-[19px] text-brand">Admin Rodalokal sedang memeriksa klaim ini.</p>
        @endif
        @if ($claim->admin_note)
            <p><span class="text-muted">Keputusan admin:</span> potongan {{ rupiah($claim->approved_amount) }}. {{ $claim->admin_note }}</p>
        @endif
    @endif
</section>
