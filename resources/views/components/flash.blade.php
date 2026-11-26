@foreach (['success' => 'bg-emerald-50 text-emerald-800', 'info' => 'bg-brand-soft text-brand', 'error' => 'bg-red-50 text-red-800'] as $key => $classes)
    @if (session($key))
        <div class="wrap pt-4">
            <div class="rounded-xl px-4 py-3 text-sm font-medium {{ $classes }}" role="{{ $key === 'error' ? 'alert' : 'status' }}">{{ session($key) }}</div>
        </div>
    @endif
@endforeach
