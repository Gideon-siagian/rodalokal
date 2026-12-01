@props(['role' => 'pelanggan'])
@if (app()->isLocal())
    @php
        $accounts = $role === 'mitra'
            ? [['Mitra · pesanan & lacak armada', 'mitra@rodalokal.test'], ['Mitra · dengan klaim', 'prawirotaman@rodalokal.test'], ['Mitra · menunggu verifikasi', 'gili@rodalokal.test']]
            : [['Pelanggan · riwayat & klaim NMAX', 'pelanggan@rodalokal.test'], ['Pelanggan · KTP sedang diperiksa', 'sari@rodalokal.test']];
    @endphp
    <section data-demo-accounts aria-labelledby="demo-akun" {{ $attributes->merge(['class' => 'flex flex-col gap-2 rounded-2xl border-[1.5px] border-dashed border-[#C9C4B8] p-3.5']) }}
        x-data="{ fill(email) { const e = document.getElementById('email'), p = document.getElementById('password'); if (e) e.value = email; if (p) p.value = 'password'; (p ?? e)?.focus(); } }">
        <div class="flex items-center justify-between gap-2">
            <h2 id="demo-akun" class="text-[13px] font-semibold leading-[18px]">Akun demo</h2>
            <span class="rounded-full bg-[#F1F0EC] px-2 py-0.5 text-[11px] font-semibold text-slate-600">Hanya lokal · sandi: password</span>
        </div>
        @foreach ($accounts as [$who, $email])
            <button type="button" @click="fill('{{ $email }}')" class="flex min-h-[44px] items-center justify-between gap-2 rounded-[10px] bg-white px-2.5 py-1.5 text-left text-ink focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/30">
                <span class="text-[13px] leading-[18px]"><b class="block font-semibold">{{ $who }}</b><span class="text-muted">{{ $email }}</span></span>
                <span class="text-xs font-semibold text-brand">Isi</span>
            </button>
        @endforeach
    </section>
@endif
