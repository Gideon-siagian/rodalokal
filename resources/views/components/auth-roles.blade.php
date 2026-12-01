@props(['active'])
<div role="group" aria-label="Masuk sebagai" {{ $attributes->merge(['class' => 'seg']) }}>
    @foreach (['pelanggan' => ['Pelanggan', route('login')], 'mitra' => ['Mitra rental', route('mitra.login')]] as $key => [$label, $href])
        <a href="{{ $href }}" @if ($active === $key) aria-current="page" @endif class="seg-btn">{{ $label }}</a>
    @endforeach
</div>
