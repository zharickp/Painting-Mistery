@extends('layouts.app')

@section('title', 'Reportes de ventas')

@php
    $pesos  = fn ($v) => '$' . number_format($v, 0, ',', '.');
    $contar = fn ($n) => $n . ' ' . ($n == 1 ? 'venta' : 'ventas');
    $totalEstados = max(1, array_sum($estados));
@endphp

@section('content')

@include('admin.partials.reportes-cabecera', ['activo' => 'ventas'])

@include('partials.cifras-inicio', ['cifras' => [
    ['Hoy', $pesos($hoy['total']), $contar($hoy['cantidad'])],
    ['Esta semana', $pesos($semana['total']), $contar($semana['cantidad'])],
    ['Este mes', $pesos($mes['total']), $contar($mes['cantidad'])],
    ['Año ' . $anio, $pesos($totalAnio), $contar($cantidadAnio)],
    ['Promedio por venta', $pesos($promedio), 'en ' . $anio],
]])

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5">
        <h2 class="font-semibold text-slate-800 dark:text-slate-100 mb-4">Ingresos por mes <span class="font-normal text-slate-400">· ventas pagadas en {{ $anio }}</span></h2>
        <div class="relative w-full h-[280px]"><canvas id="graficaVentas"></canvas></div>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5">
        <h2 class="font-semibold text-slate-800 dark:text-slate-100">Estado de las ventas</h2>
        <p class="text-sm text-slate-400 mb-4">{{ array_sum($estados) }} órdenes registradas</p>
        <ul class="space-y-4 text-sm">
            @foreach ([['Pagadas', 'pagada', 'bg-emerald-500'], ['Pendientes', 'pendiente', 'bg-amber-400'], ['Canceladas', 'cancelada', 'bg-rose-500']] as [$nombre, $clave, $color])
                <li>
                    <div class="flex justify-between mb-1">
                        <span class="text-slate-700 dark:text-slate-200">{{ $nombre }}</span>
                        <span class="font-semibold text-slate-800 dark:text-slate-100">{{ $estados[$clave] }} <span class="font-normal text-slate-400">({{ round($estados[$clave] / $totalEstados * 100) }}%)</span></span>
                    </div>
                    <div class="h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                        <div class="h-full {{ $color }}" style="width: {{ round($estados[$clave] / $totalEstados * 100) }}%"></div>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
        <h2 class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 font-semibold text-slate-800 dark:text-slate-100">Productos más vendidos <span class="font-normal text-slate-400">· {{ $anio }}</span></h2>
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
                    <tr><td colspan="3" class="px-5 py-8 text-center text-slate-400">No hay ventas de productos en {{ $anio }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
        <h2 class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 font-semibold text-slate-800 dark:text-slate-100">Detalle por mes <span class="font-normal text-slate-400">· {{ $anio }}</span></h2>
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-800/40">
                    <th class="px-5 py-2.5 font-medium">Mes</th>
                    <th class="px-5 py-2.5 font-medium text-center">Ventas</th>
                    <th class="px-5 py-2.5 font-medium text-right">Ingresos</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($porMes as $fila)
                    <tr>
                        <td class="px-5 py-2.5 text-slate-800 dark:text-slate-100">{{ $fila['mes_largo'] }}</td>
                        <td class="px-5 py-2.5 text-center text-slate-600 dark:text-slate-300">{{ $fila['cantidad'] }}</td>
                        <td class="px-5 py-2.5 text-right font-semibold text-slate-800 dark:text-slate-100">{{ $pesos($fila['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@include('admin.partials.grafica-script')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const g = window.pmGrafica;
    new Chart(document.getElementById('graficaVentas'), {
        type: 'bar',
        data: {
            labels: @json(array_column($porMes, 'mes')),
            datasets: [{
                label: 'Ingresos',
                data: @json(array_column($porMes, 'total')),
                backgroundColor: '#dc2626',
                borderRadius: 4,
                maxBarThickness: 34,
            }],
        },
        options: g.opcionesBarras(),
    });

});
</script>
@endsection
