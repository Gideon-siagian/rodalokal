@props(['href', 'active' => false, 'icon', 'label'])
<a href="{{ $href }}" @if ($active) aria-current="page" @endif @class([
    'relative flex min-h-[56px] flex-1 flex-col items-center justify-center gap-0.5 text-[11px] font-semibold',
    'text-brand' => $active,
    'text-muted' => ! $active,
])>
    {{ $slot }}
    <x-icon :name="$icon" class="h-[22px] w-[22px]" />
    <span>{{ $label }}</span>
</a>
