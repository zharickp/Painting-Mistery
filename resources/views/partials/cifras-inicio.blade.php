{{-- Fila de cifras del inicio. $cifras: [[título, valor, detalle, enlace], ...] --}}
<div class="mb-6 grid grid-cols-2 {{ count($cifras) === 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-4' }} bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 divide-x divide-y lg:divide-y-0 divide-slate-100 dark:divide-slate-800 overflow-hidden">
    @foreach ($cifras as [$titulo, $valor, $detalle, $enlace])
        <a href="{{ $enlace }}" class="block px-5 py-4 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition">
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ $titulo }}</p>
            <p class="mt-1 text-2xl font-bold text-slate-800 dark:text-slate-100">{{ $valor }}</p>
            <p class="text-xs text-slate-400 dark:text-slate-500">{{ $detalle }}</p>
        </a>
    @endforeach
</div>
