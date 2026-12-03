{{-- Fila de cifras (inicio y reportes). $cifras: [[título, valor, detalle, enlace|null], ...] --}}
@php
    $columnas = [2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3', 4 => 'lg:grid-cols-4', 5 => 'lg:grid-cols-5'][count($cifras)] ?? 'lg:grid-cols-4';
@endphp
<div class="mb-6 grid grid-cols-2 {{ $columnas }} bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 divide-x divide-y lg:divide-y-0 divide-slate-100 dark:divide-slate-800 overflow-hidden">
    @foreach ($cifras as $c)
        @php [$titulo, $valor, $detalle] = $c; $enlace = $c[3] ?? null; @endphp
        <{{ $enlace ? 'a' : 'div' }} @if ($enlace) href="{{ $enlace }}" @endif
            class="block px-5 py-4 {{ $enlace ? 'hover:bg-slate-50 dark:hover:bg-slate-800/50 transition' : '' }}">
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ $titulo }}</p>
            <p class="mt-1 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ $valor }}</p>
            <p class="text-xs text-slate-400 dark:text-slate-500">{{ $detalle }}</p>
        </{{ $enlace ? 'a' : 'div' }}>
    @endforeach
</div>
