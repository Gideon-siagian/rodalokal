<x-admin-layout title="Mitra">
    <h1 class="text-[26px] text-brand-deep">Mitra rental</h1>
    <p class="text-sm text-muted">Setujui rental baru sebelum tampil di pencarian, dan tangguhkan rental yang bermasalah.</p>

    <div class="mt-5 flex flex-wrap gap-2">
        @foreach (\App\Enums\PartnerStatus::cases() as $s)
            <a href="{{ route('admin.partners.index', ['status' => $s->value]) }}" @class(['tog', 'tog-on' => $status === $s])>{{ $s->label() }} ({{ $counts[$s->value] ?? 0 }})</a>
        @endforeach
    </div>

    <div class="mt-5 overflow-x-auto rounded-2xl border border-line bg-white shadow-soft">
        <table class="w-full text-sm">
            <thead class="bg-mint text-left text-xs text-muted">
                <tr class="[&_th]:px-4 [&_th]:py-2.5"><th>Rental</th><th>Kota · area</th><th>Daftar</th><th>Armada</th><th></th></tr>
            </thead>
            <tbody class="[&_td]:border-t [&_td]:border-line [&_td]:px-4 [&_td]:py-3">
                @forelse ($partners as $p)
                    <tr>
                        <td><b>{{ $p->name }}</b><div class="text-xs text-muted">{{ $p->email }}</div></td>
                        <td class="text-muted">{{ $p->city->name }} · {{ $p->area }}</td>
                        <td class="whitespace-nowrap text-muted">{{ $p->created_at->translatedFormat('j M Y') }}</td>
                        <td>{{ $p->vehicles_count }} kendaraan</td>
                        <td class="text-right"><a class="btn-out btn-sm" href="{{ route('admin.partners.show', $p) }}">Periksa</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-muted">Tidak ada mitra berstatus "{{ $status->label() }}".</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
