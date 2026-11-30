@props(['role' => 'pelanggan'])
@if (app()->isLocal())
    <p class="mt-4 rounded-[10px] border border-dashed border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-600">
        Akun demo: <b>{{ $role === 'mitra' ? 'mitra@rodalokal.test' : 'pelanggan@rodalokal.test' }}</b> / <b>password</b>
    </p>
@endif
