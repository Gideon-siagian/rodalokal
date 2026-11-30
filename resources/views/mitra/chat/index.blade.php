<x-mitra-layout title="Chat">
    <h1 class="mb-5 text-[26px] text-brand">Chat pelanggan</h1>
    <div class="grid gap-5 lg:grid-cols-[320px_minmax(0,1fr)]">
        <nav class="grid content-start gap-2" aria-label="Daftar percakapan">
            @forelse ($threads as $thread)
                @php
                    $active = $current && $current['vehicle']->id === (int) $thread->vehicle_id && $current['user']->id === (int) $thread->user_id;
                @endphp
                <a href="{{ route('mitra.chat.index', ['v' => $thread->vehicle_id, 'u' => $thread->user_id]) }}" @class([
                    'grid gap-0.5 rounded-xl border p-3 text-sm',
                    'border-brand bg-brand-soft' => $active,
                    'border-line bg-white hover:border-brand' => ! $active,
                ])>
                    <b>{{ $users[$thread->user_id]->name }}</b>
                    <span class="text-muted">{{ $vehicles[$thread->vehicle_id]->model }} · {{ $thread->total }} pesan</span>
                </a>
            @empty
                <p class="text-sm text-muted">Belum ada pertanyaan dari pelanggan.</p>
            @endforelse
        </nav>

        @if ($current)
            <section class="panel grid gap-3">
                <div>
                    <h2 class="text-base font-bold">{{ $current['user']->name }}</h2>
                    <p class="text-sm text-muted">Tentang {{ $current['vehicle']->model }} ({{ $current['vehicle']->maskedPlate() }})</p>
                </div>
                <div class="flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm">
                    <x-icon name="lock" class="mt-0.5 text-amber-700" />
                    <span>Nomor HP dan ajakan transaksi di luar Rodalokal disensor sampai pesanan dikonfirmasi. Transaksi di luar platform tidak mendapat perlindungan dan bisa membuat akunmu dibekukan.</span>
                </div>
                <div class="grid max-h-96 gap-2 overflow-y-auto p-1">
                    @foreach ($messages as $message)
                        <div @class([
                            'max-w-[80%] rounded-2xl px-3 py-2 text-sm',
                            'justify-self-end rounded-br-sm bg-brand text-white' => $message->sender === 'partner',
                            'justify-self-start rounded-bl-sm bg-mint' => $message->sender !== 'partner',
                        ])>{{ $message->body }}</div>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('mitra.chat.store', [$current['vehicle'], $current['user']]) }}" class="flex gap-2">
                    @csrf
                    <input name="body" class="input" placeholder="Tulis balasan" maxlength="500" required aria-label="Balasan">
                    <button class="btn">Kirim</button>
                </form>
                <x-input-error :messages="$errors->get('body')" />
            </section>
        @endif
    </div>
</x-mitra-layout>
