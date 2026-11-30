<section>
    <header class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-bold text-ink">Verifikasi identitas</h2>
        <span class="chip {{ $user->kycChipClass() }}">{{ $user->kycLabel() }}</span>
    </header>
    <p class="mt-1 text-sm text-muted">
        @switch ($user->kyc_status)
            @case ('verified') KTP-mu sudah disetujui. Kamu bisa memesan tanpa unggah ulang. @break
            @case ('pending') KTP-mu sedang diperiksa admin. Pesananmu tetap dibuat; rental bisa menerimanya setelah KTP disetujui. @break
            @case ('rejected') Verifikasi KTP ditolak: {{ rtrim($user->kyc_rejection_reason, '.') }}. Unggah ulang foto yang jelas saat memesan berikutnya. @break
            @default Kamu akan diminta mengunggah foto KTP dan selfie saat pertama kali memesan.
        @endswitch
    </p>
</section>
