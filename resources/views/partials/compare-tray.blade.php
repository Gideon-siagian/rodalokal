<div class="h-20" aria-hidden="true"></div>
<div class="fixed inset-x-0 bottom-0 z-[1100] border-t border-line bg-white shadow-[0_-6px_20px_rgba(0,0,0,.08)]">
    <div class="wrap flex flex-wrap items-center gap-3 py-3">
        <span class="text-sm font-semibold">Bandingkan ({{ $items->count() }}/3)</span>
        <div class="flex min-w-0 flex-1 flex-wrap gap-2">
            @foreach ($items as $v)
                <form method="POST" action="{{ route('compare.remove', $v) }}" class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 py-1 pl-3 pr-1 text-sm">
                    @csrf @method('DELETE')
                    {{ $v->model }} · {{ $v->partner->name }}
                    <button class="grid h-6 w-6 place-items-center rounded-full bg-white" aria-label="Hapus {{ $v->model }} dari perbandingan">×</button>
                </form>
            @endforeach
        </div>
        @if ($items->count() >= 2)
            <a href="{{ route('compare.index') }}" class="btn">Bandingkan sekarang</a>
        @else
            <span class="btn pointer-events-none opacity-50" aria-disabled="true">Pilih 1 lagi</span>
        @endif
    </div>
</div>
