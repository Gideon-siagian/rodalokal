<x-site-layout title="Kredit foto">
    <div class="wrap max-w-3xl py-8">
        <h1 class="text-2xl">Kredit foto</h1>
        <p class="mt-2 text-sm text-muted">Foto contoh kendaraan berasal dari Wikimedia Commons dan dipakai sesuai lisensinya. Foto bisa berbeda dari unit yang disewakan; mitra bisa mengganti dengan foto kendaraannya sendiri.</p>

        <ul class="mt-6 grid gap-3">
            @foreach (config('vehicle_photos.files') as $slug => [$title, $author, $license, $source])
                <li class="panel flex items-center gap-4 p-3">
                    <img src="{{ asset("images/kendaraan/{$slug}.jpg") }}" alt="" loading="lazy" class="aspect-[4/3] w-24 shrink-0 rounded-lg object-cover">
                    <div class="min-w-0 text-sm">
                        <a class="link block truncate font-semibold" href="{{ $source }}" target="_blank" rel="noopener">{{ $title }}</a>
                        <span class="text-muted">oleh {{ $author }} · {{ $license }}</span>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</x-site-layout>
