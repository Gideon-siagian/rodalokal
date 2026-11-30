<x-admin-layout title="Sengketa klaim">
    <h1 class="text-[26px] text-brand-deep">Sengketa klaim</h1>
    <p class="text-sm text-muted">Klaim kerusakan yang dibantah pelanggan. Periksa foto bukti dan kedua catatan, lalu tentukan potongan deposit.</p>

    <div class="mt-5 flex gap-2">
        <a href="{{ route('admin.claims.index') }}" @class(['tog', 'tog-on' => $tab === 'menunggu'])>Menunggu</a>
        <a href="{{ route('admin.claims.index', ['tab' => 'riwayat']) }}" @class(['tog', 'tog-on' => $tab === 'riwayat'])>Riwayat</a>
    </div>

    <div class="mt-5 overflow-x-auto rounded-2xl border border-line bg-white shadow-soft">
        <table class="w-full text-sm">
            <thead class="bg-mint text-left text-xs text-muted">
                <tr class="[&_th]:px-4 [&_th]:py-2.5"><th>Pesanan</th><th>Kendaraan · rental</th><th>Pelanggan</th><th>Klaim</th><th>{{ $tab === 'menunggu' ? 'Dibantah' : 'Diputuskan' }}</th><th></th></tr>
            </thead>
            <tbody class="[&_td]:border-t [&_td]:border-line [&_td]:px-4 [&_td]:py-3">
                @forelse ($claims as $claim)
                    <tr>
                        <td class="whitespace-nowrap font-semibold">{{ $claim->booking->code }}</td>
                        <td>{{ $claim->booking->vehicle->model }} <span class="text-muted">· {{ $claim->booking->partner->name }}</span><div class="text-xs text-muted">{{ $claim->description }}</div></td>
                        <td>{{ $claim->booking->user->name }}</td>
                        <td class="whitespace-nowrap tabular-nums">{{ rupiah($claim->amount) }}@if ($tab === 'riwayat')<div class="text-xs text-muted">diputuskan {{ rupiah($claim->approved_amount) }}</div>@endif</td>
                        <td class="whitespace-nowrap text-muted">{{ ($tab === 'menunggu' ? $claim->responded_at : $claim->decided_at)?->diffForHumans() }}</td>
                        <td class="text-right"><a class="btn-out btn-sm" href="{{ route('admin.claims.show', $claim) }}">Periksa</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-muted">{{ $tab === 'menunggu' ? 'Tidak ada klaim yang dibantah.' : 'Belum ada klaim yang diputuskan.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tab === 'riwayat')
        <div class="mt-4">{{ $claims->links() }}</div>
    @endif
</x-admin-layout>
