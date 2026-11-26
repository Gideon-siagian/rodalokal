<div class="h-16 sm:h-20" aria-hidden="true"></div>
<div class="fixed inset-x-0 bottom-0 z-[1100] border-t border-line bg-white pb-[env(safe-area-inset-bottom)] shadow-[0_-6px_20px_rgba(0,0,0,.08)]">
    <div class="wrap flex items-center gap-3 py-2.5 sm:py-3">
        <span class="shrink-0 whitespace-nowrap text-sm font-semibold">Bandingkan ({{ $items->count() }}/3)</span>
        <div class="hidden min-w-0 flex-1 gap-2 overflow-hidden sm:flex">
            @foreach ($items as $v)
                <form method="POST" action="{{ route('compare.remove', $v) }}" class="inline-flex min-w-0 max-w-[16rem] items-center gap-1.5 rounded-full bg-slate-100 py-1 pl-3 pr-1 text-sm">
                    @csrf @method('DELETE')
                    <span class="truncate whitespace-nowrap" title="{{ $v->model }} · {{ $v->partner->name }}">{{ $v->model }} · {{ $v->partner->name }}</span>
                    <button class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-white" aria-label="Hapus {{ $v->model }} dari perbandingan">×</button>
                </form>
            @endforeach
        </div>
        <div class="ml-auto shrink-0">
            @if ($items->count() >= 2)
                <a href="{{ route('compare.index') }}" class="btn whitespace-nowrap">Bandingkan sekarang</a>
            @else
                <span class="btn pointer-events-none whitespace-nowrap opacity-50" aria-disabled="true">Pilih 1 lagi</span>
            @endif
        </div>
    </div>
</div>
