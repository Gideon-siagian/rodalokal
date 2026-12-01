<x-site-layout title="Kotak surat demo">
    <div class="wrap max-w-4xl py-10">
        <div class="section-head">
            <div>
                <h1 class="text-3xl">Kotak surat demo</h1>
                <p>Email yang dikirim aplikasi di komputer lokal. Halaman ini tidak ada di produksi.</p>
            </div>
            @if ($mails->isNotEmpty())
                <form method="POST" action="{{ route('dev.mails.clear') }}" onsubmit="return confirm('Hapus semua email demo?')">@csrf<button class="btn-out btn-sm">Kosongkan</button></form>
            @endif
        </div>
        <div class="mt-5 overflow-hidden rounded-2xl border border-line bg-white shadow-soft">
            @forelse ($mails as $mail)
                <a href="{{ route('dev.mails.show', $mail) }}" class="flex flex-wrap items-baseline justify-between gap-2 border-b border-line px-4 py-3 text-sm last:border-b-0 hover:bg-mint">
                    <span><b>{{ $mail->subject }}</b> <span class="text-muted">· {{ $mail->to }}</span></span>
                    <span class="text-xs text-muted">{{ $mail->created_at->diffForHumans() }}</span>
                </a>
            @empty
                <p class="px-4 py-10 text-center text-sm text-muted">Belum ada email. Coba buat pesanan atau aksi lain, lalu muat ulang halaman ini (pastikan <code>php artisan queue:work</code> berjalan).</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $mails->links() }}</div>
    </div>
</x-site-layout>
