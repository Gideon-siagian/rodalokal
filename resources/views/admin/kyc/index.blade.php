<x-admin-layout title="Verifikasi KTP">
    <h1 class="text-[26px] text-brand-deep">Verifikasi KTP</h1>
    <p class="text-sm text-muted">Periksa foto KTP dan selfie pelanggan. Pesanan pelanggan baru bisa diterima rental setelah KTP disetujui.</p>

    <div class="mt-5 flex gap-2">
        <a href="{{ route('admin.kyc.index') }}" @class(['tog', 'tog-on' => $tab === 'menunggu'])>Menunggu</a>
        <a href="{{ route('admin.kyc.index', ['tab' => 'riwayat']) }}" @class(['tog', 'tog-on' => $tab === 'riwayat'])>Riwayat</a>
    </div>

    <div class="mt-5 overflow-x-auto rounded-2xl border border-line bg-white shadow-soft">
        <table class="w-full text-sm">
            <thead class="bg-mint text-left text-xs text-muted">
                <tr class="[&_th]:px-4 [&_th]:py-2.5">
                    <th>Pelanggan</th><th>Email</th><th>{{ $tab === 'menunggu' ? 'Diunggah' : 'Diperiksa' }}</th><th>{{ $tab === 'menunggu' ? 'Pesanan tertahan' : 'Hasil' }}</th><th></th>
                </tr>
            </thead>
            <tbody class="[&_td]:border-t [&_td]:border-line [&_td]:px-4 [&_td]:py-3">
                @forelse ($users as $u)
                    <tr>
                        <td class="font-semibold">{{ $u->name }}</td>
                        <td class="text-muted">{{ $u->email }}</td>
                        <td class="whitespace-nowrap text-muted">{{ ($tab === 'menunggu' ? $u->updated_at : $u->kyc_reviewed_at)?->diffForHumans() }}</td>
                        <td>
                            @if ($tab === 'menunggu')
                                {{ $u->held_count ? $u->held_count.' pesanan' : '–' }}
                            @else
                                <span class="chip {{ $u->kycChipClass() }}">{{ $u->kycLabel() }}</span>
                            @endif
                        </td>
                        <td class="text-right"><a class="btn-out btn-sm" href="{{ route('admin.kyc.show', $u) }}">Periksa</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-muted">{{ $tab === 'menunggu' ? 'Tidak ada KTP yang menunggu pemeriksaan.' : 'Belum ada riwayat pemeriksaan.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tab === 'riwayat')
        <div class="mt-4">{{ $users->links() }}</div>
    @endif
</x-admin-layout>
