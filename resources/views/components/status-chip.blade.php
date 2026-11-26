@props(['status'])
<span {{ $attributes->merge(['class' => 'chip '.$status->chipClass()]) }}>{{ $status->label() }}</span>
