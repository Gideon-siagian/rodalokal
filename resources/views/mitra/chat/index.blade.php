<x-mitra-layout title="Chat pelanggan">
    <div class="grid gap-4 lg:grid-cols-[320px_minmax(0,1fr)]">
        <nav class="grid content-start gap-2" aria-label="Daftar percakapan">
            @forelse ($threads as $thread)
                @php
                    $active = $current && $current['vehicle']->id === (int) $thread->vehicle_id && $current['user']->id === (int) $thread->user_id;
                @endphp
                <a href="{{ route('mitra.chat.index', ['v' => $thread->vehicle_id, 'u' => $thread->user_id]) }}" @class([
                    'card grid min-h-[44px] gap-0.5 text-sm',
                    '!border-brand bg-brand-soft' => $active,
                    'hover:border-brand' => ! $active,
                ])>
                    <b>{{ $users[$thread->user_id]->name }}</b>
                    <span class="text-muted">{{ $vehicles[$thread->vehicle_id]->model }} · {{ $thread->total }} pesan</span>
                </a>
            @empty
                <div class="card text-center text-sm text-muted">Belum ada pertanyaan dari pelanggan.</div>
            @endforelse
        </nav>

        @if ($current)
            <section class="card grid content-start gap-3">
                <div class="border-b border-line pb-3">
                    <h2 class="text-base font-bold">{{ $current['user']->name }}</h2>
                    <p class="text-sm text-muted">Tentang {{ $current['vehicle']->model }} ({{ $current['vehicle']->maskedPlate() }})</p>
                </div>
                <div class="flex gap-3 rounded-xl bg-brand-soft px-4 py-3 text-sm">
                    <x-icon name="lock" class="mt-0.5 shrink-0 text-brand-deep" />
                    <span>Nomor HP dan ajakan transaksi di luar Rodalokal disensor sampai pesanan dikonfirmasi. Transaksi di luar platform tidak mendapat perlindungan dan bisa membuat akunmu dibekukan.</span>
                </div>
                <div class="grid max-h-96 gap-2 overflow-y-auto p-1">
                    @foreach ($messages as $message)
                        <div @class([
                            'max-w-[80%] rounded-2xl px-3.5 py-2 text-sm',
                            'ml-auto justify-self-end rounded-br-md bg-brand text-white' => $message->sender === 'partner',
                            'justify-self-start rounded-bl-md bg-mint' => $message->sender !== 'partner',
                        ])>{{ $message->body }}</div>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('mitra.chat.store', [$current['vehicle'], $current['user']]) }}" class="flex gap-2">
                    @csrf
                    <input name="body" class="input min-w-0 flex-1" placeholder="Tulis balasan" maxlength="500" required aria-label="Balasan">
                    <button class="btn">Kirim</button>
                </form>
                <x-input-error :messages="$errors->get('body')" />
            </section>
        @endif
    </div>
</x-mitra-layout>
