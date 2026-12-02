{{-- Traza de una venta: cada paso con quién lo hizo y cuándo.
     Uso: @include('partials.historial-venta', ['venta' => $venta]) --}}
<div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
    <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100 uppercase tracking-wider mb-4">Historial</h2>

    @if($venta->historial->isEmpty())
        <p class="text-sm text-slate-400">Sin movimientos registrados.</p>
    @else
        <ol class="relative border-l border-slate-200 dark:border-slate-700 ml-1.5 space-y-5">
            @foreach($venta->historial as $h)
                <li class="pl-5">
                    <span class="absolute -left-[5px] mt-1.5 h-2.5 w-2.5 rounded-full {{ $h->color() }}"></span>
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $h->descripcion }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        {{ $h->responsable() }} · {{ $h->created_at?->format('d/m/Y h:i A') }}
                    </p>
                </li>
            @endforeach
        </ol>
    @endif
</div>
