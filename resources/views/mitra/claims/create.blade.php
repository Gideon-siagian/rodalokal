<x-mitra-layout title="Klaim kerusakan">
    <a href="{{ route('mitra.dashboard') }}" class="link text-sm">← Pesanan</a>
    <h1 class="mt-2 text-[26px] text-brand">Ajukan klaim kerusakan</h1>
    <p class="text-sm text-muted">{{ $booking->vehicle->model }} · {{ $booking->vehicle->plate }} · {{ $booking->user->name }} · {{ $booking->code }}</p>

    <div class="mt-5 max-w-2xl rounded-2xl bg-mint px-4 py-3 text-sm">
        Mengirim klaim sekaligus <b>mengonfirmasi kendaraan sudah kembali</b>. Dana sewa langsung dicairkan; deposit {{ rupiah($booking->deposit) }} ditahan sampai pelanggan menanggapi (paling lama {{ (int) config('rodalokal.claim_response_hours') }} jam). Bila pelanggan membantah, admin Rodalokal yang memutuskan.
    </div>

    <form method="POST" action="{{ route('mitra.claims.store', $booking) }}" enctype="multipart/form-data" class="panel mt-5 grid max-w-2xl gap-4">
        @csrf
        <label>
            <span class="field-label">Nilai potongan deposit (Rp, maksimal {{ rupiah($booking->deposit) }})</span>
            <input type="number" name="amount" min="1000" max="{{ $booking->deposit }}" step="1000" required class="input" value="{{ old('amount') }}">
            <x-input-error :messages="$errors->get('amount')" class="mt-1" />
        </label>
        <label>
            <span class="field-label">Deskripsi kerusakan</span>
            <textarea name="description" rows="3" minlength="10" maxlength="500" required class="input" placeholder="mis. Lecet di bodi samping kiri, spion kanan retak">{{ old('description') }}</textarea>
            <x-input-error :messages="$errors->get('description')" class="mt-1" />
        </label>
        <label>
            <span class="field-label">Foto bukti (1–4 foto, JPG/PNG/WebP, maks. 4 MB per foto)</span>
            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required class="text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
            <x-input-error :messages="$errors->get('photos')" class="mt-1" />
            @foreach ($errors->get('photos.*') as $messages)
                <x-input-error :messages="$messages" class="mt-1" />
            @endforeach
        </label>
        <div class="flex flex-wrap gap-2">
            <button class="btn" onclick="return confirm('Kirim klaim dan konfirmasi kendaraan sudah kembali?')">Kirim klaim &amp; konfirmasi kembali</button>
            <a class="btn-ghost" href="{{ route('mitra.dashboard') }}">Batal</a>
        </div>
    </form>
</x-mitra-layout>
