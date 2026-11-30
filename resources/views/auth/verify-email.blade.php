<x-auth-layout title="Verifikasi email" photo="honda-vario-125" background="mitsubishi-xpander" heading="Cek kotak masukmu">
    <h1 class="text-2xl">Verifikasi email</h1>
    <p class="mt-1 text-sm text-muted">Terima kasih sudah mendaftar. Klik tautan yang kami kirim ke emailmu untuk memverifikasi akun. Belum menerima? Kami bisa kirim ulang.</p>

    @if (session('status') == 'verification-link-sent')
        <div class="mt-5 rounded-[10px] bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">Tautan verifikasi baru sudah dikirim ke emailmu.</div>
    @endif

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>Kirim ulang email verifikasi</x-primary-button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="link text-sm">Keluar</button>
        </form>
    </div>
</x-auth-layout>
