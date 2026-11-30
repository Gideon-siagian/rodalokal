<x-admin-layout title="Ringkasan">
    <h1 class="text-[26px] text-brand-deep">Ringkasan</h1>
    <p class="text-sm text-muted">Antrean pemeriksaan yang perlu ditindaklanjuti.</p>

    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-5">
        @foreach ([
            ['KTP menunggu', $stats['kyc_pending'], route('admin.kyc.index')],
            ['Mitra menunggu', $stats['partner_pending'], route('admin.partners.index')],
            ['Mitra ditangguhkan', $stats['partner_suspended'], route('admin.partners.index', ['status' => 'suspended'])],
            ['Pesanan tertahan KTP', $stats['held_bookings'], route('admin.kyc.index')],
            ['Sengketa klaim', $stats['claims_disputed'], route('admin.claims.index')],
        ] as [$label, $value, $href])
            <a href="{{ $href }}" class="rounded-2xl bg-mint px-5 py-4 transition hover:ring-2 hover:ring-brand/30">
                <span class="text-[13px] font-medium text-muted">{{ $label }}</span>
                <span class="mt-0.5 block text-[26px] font-bold tabular-nums text-ink">{{ $value }}</span>
            </a>
        @endforeach
    </div>

    <div class="mt-8 grid gap-8 2xl:grid-cols-2">
    <section>
        <div class="section-head"><div><h2>KTP menunggu pemeriksaan</h2><p>Lima antrean terlama</p></div><a class="btn-out btn-sm" href="{{ route('admin.kyc.index') }}">Lihat semua</a></div>
        <div class="mt-3 grid gap-2">
            @forelse ($kycQueue as $u)
                <a href="{{ route('admin.kyc.show', $u) }}" class="flex items-center justify-between gap-3 rounded-2xl border border-line bg-white px-4 py-3 text-sm hover:border-brand">
                    <span><b>{{ $u->name }}</b> <span class="text-muted">· {{ $u->email }}</span></span>
                    <span class="text-muted">{{ $u->updated_at->diffForHumans() }}</span>
                </a>
            @empty
                <p class="rounded-2xl bg-mint px-4 py-6 text-center text-sm text-muted">Tidak ada KTP yang menunggu.</p>
            @endforelse
        </div>
    </section>
    <section>
        <div class="section-head"><div><h2>Mitra menunggu verifikasi</h2><p>Lima pendaftar terlama</p></div><a class="btn-out btn-sm" href="{{ route('admin.partners.index') }}">Lihat semua</a></div>
        <div class="mt-3 grid gap-2">
            @forelse ($partnerQueue as $p)
                <a href="{{ route('admin.partners.show', $p) }}" class="flex items-center justify-between gap-3 rounded-2xl border border-line bg-white px-4 py-3 text-sm hover:border-brand">
                    <span><b>{{ $p->name }}</b> <span class="text-muted">· {{ $p->city->name }}</span></span>
                    <span class="text-muted">{{ $p->created_at->diffForHumans() }}</span>
                </a>
            @empty
                <p class="rounded-2xl bg-mint px-4 py-6 text-center text-sm text-muted">Tidak ada mitra yang menunggu.</p>
            @endforelse
        </div>
    </section>
    </div>
</x-admin-layout>
