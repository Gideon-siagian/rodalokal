<x-admin-layout :title="'KTP '.$user->name">
    <a href="{{ route('admin.kyc.index') }}" class="link text-sm">← Verifikasi KTP</a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-[26px] text-brand-deep">{{ $user->name }}</h1>
            <p class="text-sm text-muted">{{ $user->email }} · {{ $user->phone ?? 'tanpa nomor HP' }} · daftar {{ $user->created_at->translatedFormat('j M Y') }}</p>
        </div>
        <span class="chip {{ $user->kycChipClass() }}">{{ $user->kycLabel() }}</span>
    </div>

    @if ($user->isKycRejected())
        <div class="mt-4 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-800"><b>Alasan penolakan:</b> {{ $user->kyc_rejection_reason }}</div>
    @endif

    <div class="mt-6 grid gap-5 md:grid-cols-2">
        @foreach (['ktp' => 'Foto KTP', 'selfie' => 'Selfie dengan KTP'] as $jenis => $label)
            <figure class="panel p-3">
                <a href="{{ route('kyc.file', [$user, $jenis]) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl bg-mint">
                    <img src="{{ route('kyc.file', [$user, $jenis]) }}" alt="{{ $label }} {{ $user->name }}" class="h-72 w-full object-contain">
                </a>
                <figcaption class="mt-2 flex justify-between gap-2 text-sm"><b>{{ $label }}</b><span class="text-muted">Klik untuk ukuran penuh</span></figcaption>
            </figure>
        @endforeach
    </div>

    @if ($held->isNotEmpty())
        <section class="mt-6">
            <h2 class="text-base font-bold">Pesanan tertahan ({{ $held->count() }})</h2>
            <ul class="mt-2 grid gap-2 text-sm">
                @foreach ($held as $booking)
                    <li class="rounded-2xl border border-line bg-white px-4 py-3">{{ $booking->code }} · {{ $booking->vehicle->model }} · {{ $booking->vehicle->partner->name }} · {{ $booking->start_date->translatedFormat('j M') }} – {{ $booking->end_date->translatedFormat('j M') }} · {{ rupiah($booking->total) }}
                        @if ($booking->kycHoldExpiresAt()) · <span class="font-semibold text-amber-700">batal otomatis {{ $booking->kycHoldExpiresAt()->translatedFormat('j M H.i') }}</span>@endif</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($user->isKycPending())
        <div class="mt-6 grid gap-4 md:grid-cols-2">
            <form method="POST" action="{{ route('admin.kyc.update', [$user, 'setujui']) }}" class="panel grid content-start gap-3">
                @csrf
                <b>Setujui</b>
                <p class="text-sm text-muted">Foto jelas, wajah di selfie cocok dengan KTP, dan nama sesuai akun.</p>
                <button class="btn w-fit">Setujui KTP</button>
            </form>
            <form method="POST" action="{{ route('admin.kyc.update', [$user, 'tolak']) }}" class="panel grid content-start gap-3">
                @csrf
                <label for="reason" class="field-label">Alasan penolakan</label>
                <textarea id="reason" name="reason" rows="3" maxlength="250" required class="input" placeholder="mis. Foto KTP buram, data tidak terbaca">{{ old('reason') }}</textarea>
                <x-input-error :messages="$errors->get('reason')" />
                <button class="btn-danger w-fit" onclick="return confirm('Tolak KTP ini? Pesanan pelanggan yang masih menunggu akan dibatalkan dengan uang kembali 100%.')">Tolak KTP</button>
            </form>
        </div>
    @endif
</x-admin-layout>
