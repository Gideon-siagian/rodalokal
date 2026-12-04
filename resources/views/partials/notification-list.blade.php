{{-- $notifications, $openRoute (nama rute dengan parameter id), $readAllRoute, $compact (opsional: tanpa judul sendiri) --}}
@php($compact = $compact ?? false)
@if ($compact)
    @if ($notifications->whereNull('read_at')->isNotEmpty())
        <form method="POST" action="{{ route($readAllRoute) }}" class="mb-3 flex justify-end">@csrf<button class="btn-out btn-sm">Tandai semua dibaca</button></form>
    @endif
@else
    <div class="section-head">
        <div><h1 class="text-[26px] text-brand-deep">Notifikasi</h1><p>Kabar terbaru tentang pesanan dan akunmu.</p></div>
        @if ($notifications->whereNull('read_at')->isNotEmpty())
            <form method="POST" action="{{ route($readAllRoute) }}">@csrf<button class="btn-out btn-sm">Tandai semua dibaca</button></form>
        @endif
    </div>
@endif
<div @class(['overflow-hidden rounded-2xl border border-line bg-white shadow-soft', 'mt-5' => ! $compact])>
    @forelse ($notifications as $n)
        <a href="{{ route($openRoute, $n->id) }}" @class(['flex gap-3 border-b border-line px-4 py-3 text-sm last:border-b-0 hover:bg-mint', 'bg-brand-soft/40' => ! $n->read_at])>
            <span @class(['mt-1.5 h-2 w-2 shrink-0 rounded-full', 'bg-brand' => ! $n->read_at, 'bg-transparent' => $n->read_at])></span>
            <span class="min-w-0 flex-1">
                <span @class(['block', 'font-bold' => ! $n->read_at, 'font-semibold' => $n->read_at])>{{ $n->data['title'] ?? 'Notifikasi' }}</span>
                <span class="block text-muted">{{ $n->data['body'] ?? '' }}</span>
            </span>
            <span class="whitespace-nowrap text-xs text-muted">{{ $n->created_at->diffForHumans() }}</span>
        </a>
    @empty
        <p class="px-4 py-10 text-center text-muted">Belum ada notifikasi.</p>
    @endforelse
</div>
