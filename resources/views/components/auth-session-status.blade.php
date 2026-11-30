@props(['status'])
@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-[10px] bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800']) }}>{{ $status }}</div>
@endif
