<div class="h-20 sm:h-24" aria-hidden="true"></div>
<div class="pointer-events-none fixed inset-x-0 bottom-0 z-[1100] px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
    <div class="wrap pointer-events-auto flex items-center gap-3 rounded-2xl bg-brand-deep px-4 py-2.5 text-white shadow-[0_8px_28px_rgba(0,0,0,.25)] sm:py-3">
        <span class="shrink-0 whitespace-nowrap text-sm font-semibold">Bandingkan ({{ $items->count() }}/3)</span>
        <div class="hidden min-w-0 flex-1 gap-2 overflow-hidden sm:flex">
            @foreach ($items as $v)
                <form method="POST" action="{{ route('compare.remove', $v) }}" class="inline-flex min-w-0 max-w-[16rem] items-center gap-1.5 rounded-full bg-white/15 py-1 pl-3 pr-1 text-sm">
                    @csrf @method('DELETE')
                    <span class="truncate whitespace-nowrap" title="{{ $v->model }} · {{ $v->partner->name }}">{{ $v->model }} · {{ $v->partner->name }}</span>
                    <button class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-white text-brand-deep" aria-label="Hapus {{ $v->model }} dari perbandingan">×</button>
                </form>
            @endforeach
        </div>
        <div class="ml-auto shrink-0">
            @if ($items->count() >= 2)
                <a href="{{ route('compare.index') }}" class="btn-accent whitespace-nowrap">Bandingkan sekarang</a>
            @else
                <span class="btn-accent pointer-events-none whitespace-nowrap opacity-60" aria-disabled="true">Pilih 1 lagi</span>
            @endif
        </div>
    </div>
</div>
