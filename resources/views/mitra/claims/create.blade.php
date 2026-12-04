<x-mitra-layout title="Ajukan klaim kerusakan" :back="route('mitra.dashboard')">
    <form method="POST" action="{{ route('mitra.claims.store', $booking) }}" enctype="multipart/form-data" class="grid max-w-2xl gap-4 pb-24 lg:pb-0"
        x-data="{ previews: [] }">
        @csrf

        <div class="card grid gap-1 text-sm">
            <b class="text-base">{{ $booking->vehicle->model }}</b>
            <span class="text-muted"><span class="plate">{{ $booking->vehicle->plate }}</span> · {{ $booking->user->name }} · {{ $booking->code }}</span>
        </div>

        <div class="rounded-2xl bg-brand-soft px-4 py-3 text-sm">
            Mengirim klaim sekaligus <b>mengonfirmasi kendaraan sudah kembali</b>. Dana sewa langsung dicairkan; deposit {{ rupiah($booking->deposit) }} ditahan sampai pelanggan menanggapi (paling lama {{ (int) config('rodalokal.claim_response_hours') }} jam). Bila pelanggan membantah, admin Rodalokal yang memutuskan.
        </div>

        <div class="card grid gap-4">
            <label>
                <span class="field-label">Nilai potongan deposit (Rp, maksimal {{ rupiah($booking->deposit) }})</span>
                <input type="number" name="amount" min="1000" max="{{ $booking->deposit }}" step="1" required class="input" value="{{ old('amount') }}">
                <x-input-error :messages="$errors->get('amount')" class="mt-1" />
            </label>
            <label>
                <span class="field-label">Deskripsi kerusakan</span>
                <textarea name="description" rows="3" minlength="10" maxlength="500" required class="input" placeholder="mis. Lecet di bodi samping kiri, spion kanan retak">{{ old('description') }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-1" />
            </label>
            <label>
                <span class="field-label">Foto bukti (1–4 foto, JPG/PNG/WebP, maks. 4 MB per foto)</span>
                <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                    @change="previews = Array.from($event.target.files).slice(0, 4).map(f => URL.createObjectURL(f))">
                <x-input-error :messages="$errors->get('photos')" class="mt-1" />
                @foreach ($errors->get('photos.*') as $messages)
                    <x-input-error :messages="$messages" class="mt-1" />
                @endforeach
            </label>
            <div class="grid grid-cols-4 gap-2" x-show="previews.length" x-cloak>
                <template x-for="src in previews" :key="src">
                    <img :src="src" alt="Pratinjau foto bukti" class="aspect-square w-full rounded-xl border border-line object-cover">
                </template>
            </div>
        </div>

        <div class="fixed inset-x-0 bottom-[72px] z-[999] flex gap-2 bg-white p-3 shadow-bar lg:static lg:bg-transparent lg:p-0 lg:shadow-none">
            <button class="btn flex-1 lg:flex-none" onclick="return confirm('Kirim klaim dan konfirmasi kendaraan sudah kembali?')">Kirim klaim &amp; konfirmasi kembali</button>
            <a class="btn-ghost" href="{{ route('mitra.dashboard') }}">Batal</a>
        </div>
    </form>
</x-mitra-layout>
