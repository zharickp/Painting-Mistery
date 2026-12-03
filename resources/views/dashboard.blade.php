@extends('layouts.app')

@section('title', 'Inicio')

@php
    $pesos  = fn ($v) => '$' . number_format($v, 0, ',', '.');
    $contar = fn ($n, $uno, $varios) => $n . ' ' . ($n == 1 ? $uno : $varios);
    $mesTexto = now()->translatedFormat('F');
@endphp

@section('content')

<div class="mb-6 flex flex-wrap items-baseline justify-between gap-2">
    <h1 class="text-2xl font-bold text-slate-800 dark:text-slate-100">Inicio</h1>
    <p class="text-sm text-slate-500 dark:text-slate-400">{{ ucfirst(now()->translatedFormat('l j \d\e F')) }}</p>
</div>

{{-- Avisos: solo salen cuando hay algo que hacer --}}
@if ($esAdmin && ($porVerificar ?? 0) > 0)
    <a href="{{ route('admin.ventas', ['estado' => 'verificar']) }}" class="mb-3 block rounded-lg border border-sky-200 bg-sky-50 dark:bg-sky-900/20 dark:border-sky-900 px-4 py-2.5 text-sm text-sky-800 dark:text-sky-300 hover:bg-sky-100 transition">
        {{ $contar($porVerificar, 'pago por verificar', 'pagos por verificar') }} · <span class="font-semibold underline">Revisar</span>
    </a>
@endif
@if (($esAdmin || $esGerente) && $stockBajo > 0)
    <a href="{{ route('admin.inventario') }}" class="mb-3 block rounded-lg border border-amber-200 bg-amber-50 dark:bg-amber-900/20 dark:border-amber-900 px-4 py-2.5 text-sm text-amber-800 dark:text-amber-300 hover:bg-amber-100 transition">
        {{ $contar($stockBajo, 'producto con stock bajo', 'productos con stock bajo') }} · <span class="font-semibold underline">Ver inventario</span>
    </a>
@endif

@if ($esAdmin || $esGerente)

    @php
        $diferenciaAnio = $ventasAnio['total'] - $comprasAnio['total'];
        $filas = [
            ['Ventas', 'venta', 'ventas', $ventasHoy, $ventasMes, $ventasAnio, route('admin.reportes')],
            ['Compras', 'compra', 'compras', $comprasHoy, $comprasMes, $comprasAnio, route('admin.reportes.compras')],
        ];
    @endphp

    {{-- Resumen: ventas y compras de hoy, del mes y del año --}}
    <div class="mb-6 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800">
                    <th class="px-3 sm:px-5 py-3 font-medium"></th>
                    <th class="px-3 sm:px-5 py-3 font-medium text-right">Hoy</th>
                    <th class="px-3 sm:px-5 py-3 font-medium text-right">{{ ucfirst($mesTexto) }}</th>
                    <th class="px-3 sm:px-5 py-3 font-medium text-right">{{ $anio }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($filas as [$nombre, $uno, $varios, $hoy, $mes, $ano, $enlace])
                    <tr>
                        <td class="px-3 sm:px-5 py-3.5"><a href="{{ $enlace }}" class="font-semibold text-slate-800 dark:text-slate-100 hover:text-red-600">{{ $nombre }}</a></td>
                        @foreach ([$hoy, $mes, $ano] as $dato)
                            <td class="px-3 sm:px-5 py-3.5 text-right whitespace-nowrap">
                                <span class="text-sm sm:text-lg font-bold text-slate-800 dark:text-slate-100">{{ $pesos($dato['total']) }}</span>
                                <span class="block text-xs text-slate-400">{{ $contar($dato['cantidad'], $uno, $varios) }}</span>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="grid grid-cols-1 {{ $esAdmin ? 'lg:grid-cols-3' : '' }} gap-6 mb-6">
        <div class="{{ $esAdmin ? 'lg:col-span-2' : '' }} bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5">
            <div class="flex flex-wrap items-baseline justify-between gap-3 mb-4">
                <h2 class="font-semibold text-slate-800 dark:text-slate-100">Ventas y compras de {{ $anio }}</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400">Diferencia:
                    <span class="font-bold {{ $diferenciaAnio >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $diferenciaAnio < 0 ? '-' : '' }}{{ $pesos(abs($diferenciaAnio)) }}</span></p>
            </div>
            <div class="relative w-full h-[280px]"><canvas id="graficaInicio"></canvas></div>
        </div>

        @if ($esAdmin)
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-5 flex flex-col">
                <h2 class="font-semibold text-slate-800 dark:text-slate-100 mb-3">Proveedores con más compras</h2>
                <ul class="divide-y divide-slate-100 dark:divide-slate-800 flex-1 text-sm">
                    @forelse ($topProveedores as $p)
                        <li class="py-2.5 flex items-center justify-between gap-3">
                            <span class="text-slate-700 dark:text-slate-200 truncate">{{ $p->nombre }}</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-100 shrink-0">{{ $pesos($p->total) }}</span>
                        </li>
                    @empty
                        <li class="py-2.5 text-slate-400">Aún no hay compras este año.</li>
                    @endforelse
                </ul>
                <a href="{{ route('admin.reportes.compras') }}" class="mt-3 text-sm font-semibold text-red-600 hover:text-red-700">Ver reporte de compras</a>
            </div>
        @endif
    </div>

    @include('admin.partials.grafica-script')
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        new Chart(document.getElementById('graficaInicio'), {
            type: 'bar',
            data: {
                labels: @json(array_column($ventasPorMes, 'mes')),
                datasets: [
                    { label: 'Ventas',  data: @json(array_column($ventasPorMes, 'total')),  backgroundColor: '#dc2626', borderRadius: 4, maxBarThickness: 22 },
                    { label: 'Compras', data: @json(array_column($comprasPorMes, 'total')), backgroundColor: '#94a3b8', borderRadius: 4, maxBarThickness: 22 },
                ],
            },
            options: window.pmGrafica.opcionesBarras(true),
        });
    });
    </script>

@elseif ($esAsesor)

    @include('partials.cifras-inicio', ['cifras' => [
        ['Ventas de hoy', $pesos($ventasHoy['total']), $contar($ventasHoy['cantidad'], 'venta', 'ventas'), route('admin.ventas')],
        ['Ventas de ' . $mesTexto, $pesos($ventasMes['total']), $contar($ventasMes['cantidad'], 'venta', 'ventas'), route('admin.ventas')],
        ['Pagos por verificar', $porVerificar, $porVerificar ? 'Revísalos hoy' : 'Al día', route('admin.ventas', ['estado' => 'verificar'])],
    ]])

    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden mb-6">
        <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800">
            <h2 class="font-semibold text-slate-800 dark:text-slate-100">Pagos por verificar</h2>
        </div>
        @if ($listaPorVerificar->isEmpty())
            <p class="px-5 py-6 text-sm text-slate-400">No hay comprobantes pendientes.</p>
        @else
            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($listaPorVerificar as $v)
                    <li class="px-5 py-3 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <div>
                            <p class="font-medium text-slate-800 dark:text-slate-100">{{ $v->usuario?->nombreCompleto() ?? 'Cliente' }} · {{ $pesos($v->total) }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $v->numero_orden }} · enviado {{ $v->pago?->comprobante_subido_en?->diffForHumans() }}</p>
                        </div>
                        <a href="{{ route('admin.ventas.show', $v->id) }}" class="px-3 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition">Revisar</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
            <h2 class="font-semibold text-slate-800 dark:text-slate-100">Últimas ventas</h2>
            <a href="{{ route('admin.ventas') }}" class="text-sm text-red-600 hover:text-red-700 font-semibold">Ver todas</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/40 text-left text-xs text-slate-500">
                        <th class="px-6 py-3 font-semibold">Orden</th>
                        <th class="px-6 py-3 font-semibold">Cliente</th>
                        <th class="px-6 py-3 font-semibold">Fecha</th>
                        <th class="px-6 py-3 font-semibold text-center">Estado</th>
                        <th class="px-6 py-3 font-semibold text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($ventasRecientes as $venta)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                            <td class="px-6 py-3.5 whitespace-nowrap"><a href="{{ route('admin.ventas.show', $venta->id) }}" class="font-mono text-xs text-slate-600 dark:text-slate-300 hover:text-red-600">{{ $venta->numero_orden }}</a></td>
                            <td class="px-6 py-3.5 whitespace-nowrap font-medium text-slate-800 dark:text-slate-100">{{ $venta->usuario->primer_nombre ?? '—' }} {{ $venta->usuario->primer_apellido ?? '' }}</td>
                            <td class="px-6 py-3.5 text-slate-500 dark:text-slate-400 text-xs">{{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y') }}</td>
                            <td class="px-6 py-3.5 text-center">@include('partials.estado-orden', ['venta' => $venta])</td>
                            <td class="px-6 py-3.5 text-right font-black text-slate-800 dark:text-slate-100">{{ $pesos($venta->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-8 text-center text-slate-400 text-xs">No hay ventas registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@else


<div class="bg-gradient-to-r from-red-600 to-rose-700 rounded-2xl p-6 mb-6 text-white flex items-center gap-6 shadow-lg shadow-red-900/20">
    <div class="h-16 w-16 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-2xl font-black shrink-0 border border-white/30">
        {{ strtoupper(substr(auth()->user()->primer_nombre,0,1)) }}
    </div>
    <div>
        <p class="text-red-200 text-xs font-bold uppercase tracking-wider mb-1">Bienvenido a tu panel</p>
        <h2 class="text-xl font-black">{{ auth()->user()->primer_nombre }} {{ auth()->user()->primer_apellido }}</h2>
        <p class="text-red-100 text-xs mt-0.5">{{ auth()->user()->correo }}</p>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    @foreach([
        ['Mis compras',   $stats['mis_pedidos'], 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z', 'bg-red-50 text-red-600'],
        ['Mis cursos',    $stats['mis_cursos'], 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z', 'bg-indigo-50 text-indigo-600'],
        ['Total comprado', '$'.number_format($stats['total_gastado'],0,',','.'), 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', 'bg-emerald-50 text-emerald-600'],
    ] as [$label, $value, $icon, $color])
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 flex items-center gap-4 shadow-xs hover:shadow-md transition">
        <div class="rounded-xl p-3 {{ explode(' ',$color)[0] }}">
            <svg class="h-6 w-6 {{ explode(' ',$color)[1] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/>
            </svg>
        </div>
        <div>
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">{{ $label }}</p>
            <p class="text-2xl font-black text-slate-800 dark:text-slate-100 mt-0.5">{{ $value }}</p>
        </div>
    </div>
    @endforeach
</div>

<div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">Mis últimas compras</h2>
        <p class="text-xs text-slate-400 mt-0.5">Tus compras más recientes</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-slate-50 text-left text-[11px] text-slate-400 uppercase tracking-wider">
                    <th class="px-6 py-3 font-semibold"># Orden</th>
                    <th class="px-6 py-3 font-semibold">Fecha</th>
                    <th class="px-6 py-3 font-semibold text-center">Estado</th>
                    <th class="px-6 py-3 font-semibold text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($misVentas as $venta)
                <tr class="hover:bg-slate-50/70 transition">
                    <td class="px-6 py-3.5 font-mono text-slate-500 dark:text-slate-400 text-xs font-semibold">#{{ str_pad($venta->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td class="px-6 py-3.5 text-slate-500 dark:text-slate-400 text-xs">{{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y') }}</td>
                    <td class="px-6 py-3.5 text-center">
                        @include('partials.estado-orden', ['venta' => $venta])
                    </td>
                    <td class="px-6 py-3.5 text-right font-black text-slate-800 dark:text-slate-100">${{ number_format($venta->total,0,',','.') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="px-6 py-12 text-center">
                        <svg class="h-10 w-10 text-slate-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                        <p class="text-slate-400 text-xs font-medium">Aún no tienes compras.</p>
                        <a href="{{ route('inicio') }}" class="mt-2 inline-block text-red-600 font-bold text-xs hover:underline">Ver catálogo en la tienda →</a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>


@endif

@endsection
