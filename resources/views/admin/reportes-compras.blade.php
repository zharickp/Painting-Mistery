@extends('layouts.app')

@section('title', 'Reportes de compras')

@php
    $pesos  = fn ($v) => '$' . number_format($v, 0, ',', '.');
    $contar = fn ($n) => $n . ' ' . ($n == 1 ? 'compra' : 'compras');
    $diferencia = $ventasAnio - $totalAnio;
@endphp

@section('content')

@include('admin.partials.reportes-cabecera', ['activo' => 'compras'])

@include('partials.cifras-inicio', ['cifras' => [
    ['Este mes', $pesos($mes['total']), $contar($mes['cantidad'])],
    ['Año ' . $anio, $pesos($totalAnio), $contar($cantidadAnio)],
    ['Promedio por compra', $pesos($promedio), 'en ' . $anio],
    ['Proveedores activos', $proveedoresActivos, 'disponibles para comprar', route('admin.proveedores.index')],
]])

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5">
        <h2 class="font-semibold text-slate-800 dark:text-slate-100 mb-4">Compras y ventas por mes <span class="font-normal text-slate-400">· {{ $anio }}</span></h2>
        <div class="relative w-full h-[280px]"><canvas id="graficaCompras"></canvas></div>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5">
        <h2 class="font-semibold text-slate-800 dark:text-slate-100 mb-4">Resumen de {{ $anio }}</h2>
        <dl class="text-sm divide-y divide-slate-100 dark:divide-slate-800">
            <div class="flex justify-between py-2.5">
                <dt class="text-slate-600 dark:text-slate-300">Ventas</dt>
                <dd class="font-semibold text-slate-800 dark:text-slate-100">{{ $pesos($ventasAnio) }}</dd>
            </div>
            <div class="flex justify-between py-2.5">
                <dt class="text-slate-600 dark:text-slate-300">Compras</dt>
                <dd class="font-semibold text-slate-800 dark:text-slate-100">{{ $pesos($totalAnio) }}</dd>
            </div>
            <div class="flex justify-between py-2.5">
                <dt class="font-semibold text-slate-700 dark:text-slate-200">Diferencia</dt>
                <dd class="text-lg font-bold {{ $diferencia >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $diferencia < 0 ? '-' : '' }}{{ $pesos(abs($diferencia)) }}</dd>
            </div>
        </dl>
        <p class="mt-3 text-xs text-slate-400">Ventas menos compras. No es la ganancia.</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
        <h2 class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 font-semibold text-slate-800 dark:text-slate-100">Proveedores principales <span class="font-normal text-slate-400">· {{ $anio }}</span></h2>
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-800/40">
                    <th class="px-5 py-2.5 font-medium">Proveedor</th>
                    <th class="px-5 py-2.5 font-medium text-center">Compras</th>
                    <th class="px-5 py-2.5 font-medium text-right">Valor</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($topProveedores as $p)
                    <tr>
                        <td class="px-5 py-2.5 text-slate-800 dark:text-slate-100">{{ $p->nombre }}</td>
                        <td class="px-5 py-2.5 text-center text-slate-600 dark:text-slate-300">{{ $p->cantidad }}</td>
                        <td class="px-5 py-2.5 text-right font-semibold text-slate-800 dark:text-slate-100">{{ $pesos($p->total) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-5 py-8 text-center text-slate-400">No hay compras registradas en {{ $anio }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
        <h2 class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 font-semibold text-slate-800 dark:text-slate-100">Productos más comprados <span class="font-normal text-slate-400">· {{ $anio }}</span></h2>
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-800/40">
                    <th class="px-5 py-2.5 font-medium">Producto</th>
                    <th class="px-5 py-2.5 font-medium text-center">Unidades</th>
                    <th class="px-5 py-2.5 font-medium text-right">Valor</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($topProductos as $tp)
                    <tr>
                        <td class="px-5 py-2.5 text-slate-800 dark:text-slate-100">{{ $tp->nombre ?? 'Producto eliminado' }}</td>
                        <td class="px-5 py-2.5 text-center text-slate-600 dark:text-slate-300">{{ $tp->unidades }}</td>
                        <td class="px-5 py-2.5 text-right font-semibold text-slate-800 dark:text-slate-100">{{ $pesos($tp->total) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-5 py-8 text-center text-slate-400">No hay compras registradas en {{ $anio }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
    <h2 class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 font-semibold text-slate-800 dark:text-slate-100">Detalle por mes <span class="font-normal text-slate-400">· {{ $anio }}</span></h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-800/40">
                    <th class="px-5 py-2.5 text-left font-medium">Mes</th>
                    <th class="px-5 py-2.5 text-center font-medium">Compras</th>
                    <th class="px-5 py-2.5 text-right font-medium">Valor comprado</th>
                    <th class="px-5 py-2.5 text-right font-medium">Ventas</th>
                    <th class="px-5 py-2.5 text-right font-medium">Diferencia</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($porMes as $i => $fila)
                    @php $dif = $ventasPorMes[$i]['total'] - $fila['total']; @endphp
                    <tr>
                        <td class="px-5 py-2.5 text-slate-800 dark:text-slate-100">{{ $fila['mes_largo'] }}</td>
                        <td class="px-5 py-2.5 text-center text-slate-600 dark:text-slate-300">{{ $fila['cantidad'] }}</td>
                        <td class="px-5 py-2.5 text-right font-semibold text-slate-800 dark:text-slate-100">{{ $pesos($fila['total']) }}</td>
                        <td class="px-5 py-2.5 text-right text-slate-600 dark:text-slate-300">{{ $pesos($ventasPorMes[$i]['total']) }}</td>
                        <td class="px-5 py-2.5 text-right font-semibold {{ $dif >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $dif < 0 ? '-' : '' }}{{ $pesos(abs($dif)) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@include('admin.partials.grafica-script')
<script>
document.addEventListener('DOMContentLoaded', () => {
    new Chart(document.getElementById('graficaCompras'), {
        type: 'bar',
        data: {
            labels: @json(array_column($porMes, 'mes')),
            datasets: [
                { label: 'Ventas',  data: @json(array_column($ventasPorMes, 'total')), backgroundColor: '#dc2626', borderRadius: 4, maxBarThickness: 22 },
                { label: 'Compras', data: @json(array_column($porMes, 'total')),       backgroundColor: '#94a3b8', borderRadius: 4, maxBarThickness: 22 },
            ],
        },
        options: window.pmGrafica.opcionesBarras(true),
    });
});
</script>
@endsection
