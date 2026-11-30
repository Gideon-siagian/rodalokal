@use('App\Enums\DamageClaimStatus')
<x-admin-layout :title="'Klaim '.$claim->booking->code">
    @php($booking = $claim->booking)
    <a href="{{ route('admin.claims.index') }}" class="link text-sm">← Sengketa klaim</a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-[26px] text-brand-deep">Klaim {{ $booking->code }}</h1>
            <p class="text-sm text-muted">{{ $booking->vehicle->model }} ({{ $booking->vehicle->plate }}) · {{ $booking->partner->name }} · penyewa {{ $booking->user->name }} · {{ $booking->start_date->translatedFormat('j M') }} – {{ $booking->end_date->translatedFormat('j M Y') }}</p>
        </div>
        <span class="chip {{ $claim->status->chipClass() }}">{{ $claim->status->label() }}</span>
    </div>

    <div class="mt-6 grid gap-5 lg:grid-cols-2">
        <section class="panel grid content-start gap-3 text-sm">
            <h2 class="text-base font-bold">Klaim dari mitra</h2>
            <p><b class="text-lg">{{ rupiah($claim->amount) }}</b> <span class="text-muted">dari deposit {{ rupiah($booking->deposit) }}</span></p>
            <p>{{ $claim->description }}</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($claim->photos as $i => $path)
                    <a href="{{ route('claims.photo', [$claim, $i]) }}" target="_blank" rel="noopener" class="block h-28 w-40 overflow-hidden rounded-xl border border-line bg-mint">
                        <img src="{{ route('claims.photo', [$claim, $i]) }}" alt="Foto bukti {{ $i + 1 }}" class="h-full w-full object-cover">
                    </a>
                @endforeach
            </div>
            <p class="text-xs text-muted">Diajukan {{ $claim->created_at->translatedFormat('j M Y H.i') }}</p>
        </section>
        <section class="panel grid content-start gap-3 text-sm">
            <h2 class="text-base font-bold">Bantahan pelanggan</h2>
            <p>{{ $claim->customer_note ?? 'Tidak ada catatan.' }}</p>
            @if ($claim->responded_at)<p class="text-xs text-muted">Dibantah {{ $claim->responded_at->translatedFormat('j M Y H.i') }}</p>@endif
            @if ($claim->admin_note)
                <div class="rounded-xl bg-mint px-3 py-2"><b>Keputusan:</b> potongan {{ rupiah($claim->approved_amount) }}. {{ $claim->admin_note }}</div>
            @endif
        </section>
    </div>

    @if ($claim->status === DamageClaimStatus::Dibantah)
        <form method="POST" action="{{ route('admin.claims.decide', $claim) }}" class="panel mt-6 grid max-w-2xl gap-4">
            @csrf
            <h2 class="text-base font-bold">Keputusan admin</h2>
            <label>
                <span class="field-label">Potongan deposit yang disetujui (Rp0 – {{ rupiah($claim->amount) }})</span>
                <input type="number" name="approved_amount" min="0" max="{{ $claim->amount }}" step="1000" class="input" value="{{ old('approved_amount', $claim->amount) }}">
                <x-input-error :messages="$errors->get('approved_amount')" class="mt-1" />
            </label>
            <label>
                <span class="field-label">Catatan keputusan (dilihat mitra &amp; pelanggan)</span>
                <textarea name="note" rows="3" maxlength="500" required class="input">{{ old('note') }}</textarea>
                <x-input-error :messages="$errors->get('note')" class="mt-1" />
            </label>
            <div class="flex flex-wrap gap-2">
                <button class="btn">Putuskan</button>
                <button class="btn-danger" name="tolak" value="1" onclick="return confirm('Tolak klaim ini? Deposit kembali penuh ke pelanggan.')">Tolak klaim (Rp0)</button>
            </div>
        </form>
    @endif
</x-admin-layout>
