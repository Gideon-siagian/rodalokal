@props(['active'])
<div {{ $attributes->merge(['class' => 'flex gap-2']) }}>
    @foreach (['pelanggan' => ['Pelanggan', route('login')], 'mitra' => ['Mitra rental', route('mitra.login')]] as $key => [$label, $href])
        <a href="{{ $href }}" @if ($active === $key) aria-current="page" @endif @class([
            'rounded-full border px-3 py-1.5 text-xs font-semibold transition',
            'border-brand/40 bg-brand-soft text-brand-deep' => $active === $key,
            'border-line text-muted hover:border-brand hover:text-brand' => $active !== $key,
        ])>{{ $label }}</a>
    @endforeach
</div>
