@use('App\Enums\DamageClaimStatus')
<section class="grid gap-3 rounded-2xl border border-amber-300 bg-amber-50/60 p-4 text-sm">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <b class="text-base">Klaim kerusakan dari {{ $booking->partner->name }}</b>
        <span class="chip {{ $claim->status->chipClass() }}">{{ $claim->status->label() }}</span>
    </div>
    <p><b>{{ rupiah($claim->amount) }}</b> <span class="text-muted">dari deposit {{ rupiah($booking->deposit) }}</span> · {{ $claim->description }}</p>
    <div class="flex flex-wrap gap-2">
        @foreach ($claim->photos as $i => $path)
            <a href="{{ route('claims.photo', [$claim, $i]) }}" target="_blank" rel="noopener" class="block h-20 w-28 overflow-hidden rounded-lg border border-line bg-white">
                <img src="{{ route('claims.photo', [$claim, $i]) }}" alt="Foto bukti {{ $i + 1 }}" class="h-full w-full object-cover">
            </a>
        @endforeach
    </div>

    @if ($claim->status === DamageClaimStatus::Diajukan)
        <p class="text-amber-800">Tanggapi sebelum {{ $claim->responseDeadline()->translatedFormat('j M H.i') }}. Bila tidak ditanggapi, potongan dianggap diterima.</p>
        <div class="grid gap-3 sm:grid-cols-2">
            <form method="POST" action="{{ route('claims.respond', [$booking, 'terima']) }}" onsubmit="return confirm(@js('Terima potongan deposit '.rupiah($claim->amount).'?'))">
                @csrf
                <button class="btn w-full">Terima potongan</button>
            </form>
            @if (now()->greaterThan($claim->responseDeadline()))
                <p class="text-muted">Batas waktu menanggapi sudah lewat; klaim akan diterima otomatis.</p>
            @else
                <form method="POST" action="{{ route('claims.respond', [$booking, 'bantah']) }}" class="grid gap-2">
                    @csrf
                    <label for="claim-note" class="field-label">Alasan bantahan</label>
                    <textarea id="claim-note" name="note" rows="3" maxlength="500" required class="input" placeholder="mis. Kerusakan itu sudah ada saat serah terima">{{ old('note') }}</textarea>
                    <x-input-error :messages="$errors->get('note')" />
                    <button class="btn-danger w-fit">Bantah klaim</button>
                </form>
            @endif
        </div>
    @else
        @if ($claim->customer_note)
            <p><span class="text-muted">Bantahanmu:</span> {{ $claim->customer_note }}</p>
        @endif
        @if ($claim->status === DamageClaimStatus::Dibantah)
            <p class="text-muted">Admin Rodalokal sedang memeriksa klaim ini.</p>
        @endif
        @if ($claim->admin_note)
            <p><span class="text-muted">Keputusan admin:</span> potongan {{ rupiah($claim->approved_amount) }}. {{ $claim->admin_note }}</p>
        @endif
    @endif
</section>
