@extends('layouts.app')
@section('title', 'Orden ' . ($venta->numero_orden ?? $venta->id))
@section('content')

@php
    // Datos del comprador y del pago (ventas antiguas sin número de orden no los tienen).
    $e = $venta->numero_orden ? $venta : null;
    $pago = $venta->pago;
    $puedeGestionar = auth()->user()->tieneRol('Administrador', 'Asesor');
@endphp

<div class="mb-6 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
    <div>
        <a href="{{ route('admin.ventas') }}" class="text-sm text-gray-400 hover:text-red-600 transition">← Volver al historial</a>
        <div class="flex flex-wrap items-center gap-3 mt-2">
            <h1 class="text-xl font-bold text-gray-800 font-mono">{{ $e?->numero_orden ?? '#' . $venta->id }}</h1>
            @include('partials.estado-orden', ['venta' => $venta])
        </div>
    </div>
    <div class="flex flex-wrap gap-2">
        @if($e)
            <a href="{{ route('admin.ventas.orden', $venta->id) }}" target="_blank" class="px-4 py-2 rounded-xl border border-gray-200 bg-white text-sm font-semibold text-gray-700 hover:border-gray-400 transition">Orden de venta</a>
        @endif
    </div>
</div>

@if($errors->any())<div class="mb-4 bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3 rounded-xl">{{ $errors->first() }}</div>@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-50 text-sm font-bold text-gray-800">Detalle</div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr class="text-xs text-gray-400 uppercase text-left">
                    <th class="px-5 py-2.5">Descripción</th><th class="px-3 py-2.5 text-center">Cant.</th><th class="px-3 py-2.5 text-right">Precio</th><th class="px-5 py-2.5 text-right">Subtotal</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($venta->detalleProductos as $d)
                    <tr>
                        <td class="px-5 py-3 text-gray-800">{{ $d->producto_nombre ?? $d->producto?->nombre ?? 'Producto' }}</td>
                        <td class="px-3 py-3 text-center text-gray-600">{{ $d->cantidad }}</td>
                        <td class="px-3 py-3 text-right text-gray-600">${{ number_format($d->precio_unitario, 0, ',', '.') }}</td>
                        <td class="px-5 py-3 text-right font-semibold">${{ number_format($d->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    @foreach($venta->detalleCursos as $c)
                    <tr>
                        <td class="px-5 py-3 text-gray-800">Curso: {{ $c->curso?->nombre ?? 'Curso' }}</td>
                        <td class="px-3 py-3 text-center text-gray-600">1</td>
                        <td class="px-3 py-3 text-right text-gray-600">${{ number_format($c->precio_unitario, 0, ',', '.') }}</td>
                        <td class="px-5 py-3 text-right font-semibold">${{ number_format($c->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @php $iva = (float) $venta->detalleProductos->sum('iva'); @endphp
            <div class="px-5 py-4 border-t border-gray-50 text-sm space-y-1 ml-auto max-w-xs">
                @if($iva > 0)<div class="flex justify-between text-gray-400 text-xs"><span>IVA (incluido)</span><span>${{ number_format($iva, 0, ',', '.') }}</span></div>@endif
                <div class="flex justify-between font-bold text-gray-900 text-base"><span>Total</span><span>${{ number_format($venta->total, 0, ',', '.') }}</span></div>
            </div>
        </div>

        {{-- Comprobante y aprobación del pago --}}
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-50 flex items-center justify-between gap-3">
                <span class="text-sm font-bold text-gray-800">Comprobante de pago</span>
                @if($pago)
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ match(true) {
                        $pago->estado === 'aprobado'  => 'bg-emerald-50 text-emerald-700',
                        $pago->estado === 'rechazado' => 'bg-rose-50 text-rose-700',
                        $pago->tieneComprobante()     => 'bg-sky-50 text-sky-700',
                        default                       => 'bg-amber-50 text-amber-700',
                    } }}">{{ $pago->estadoEtiqueta() }}</span>
                @endif
            </div>
            <div class="p-5">
                @if($pago?->tieneComprobante())
                    <div class="flex flex-col sm:flex-row gap-5">
                        <a href="{{ route('comprobantes.ver', $pago->id) }}" target="_blank" title="Abrir en grande"
                           class="shrink-0 block w-full sm:w-56 rounded-lg border border-gray-200 overflow-hidden bg-gray-50 hover:border-gray-400 transition">
                            @if($pago->comprobanteEsPdf())
                                <div class="h-72 flex flex-col items-center justify-center gap-2 text-gray-500">
                                    <svg class="h-10 w-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    <span class="text-xs font-semibold">Abrir PDF</span>
                                </div>
                            @else
                                <img src="{{ route('comprobantes.ver', $pago->id) }}" alt="Comprobante de pago" class="w-full h-72 object-contain">
                            @endif
                        </a>
                        <div class="flex-1 text-sm space-y-1.5">
                            <p><span class="text-gray-400">Enviado:</span> {{ $pago->comprobante_subido_en?->format('d/m/Y h:i A') }}</p>
                            <p><span class="text-gray-400">Valor:</span> <span class="font-semibold">${{ number_format($pago->valor, 0, ',', '.') }}</span> por {{ $pago->metodoPago?->nombre ?? '—' }}</p>
                            @if($pago->revisadoPor)
                                <p><span class="text-gray-400">{{ $pago->estado === 'aprobado' ? 'Aprobado por:' : 'Rechazado por:' }}</span>
                                    <span class="font-semibold text-gray-800">{{ $pago->revisadoPor->nombreCompleto() }}</span>
                                    <span class="text-gray-400">· {{ $pago->fecha_revision?->format('d/m/Y h:i A') }}</span></p>
                            @endif
                            @if($pago->estado === 'rechazado')
                                <p><span class="text-gray-400">Motivo:</span> {{ $pago->motivo_rechazo }}</p>
                            @endif

                            @if($puedeGestionar && $venta->estado === 'pendiente' && $pago->esperandoRevision())
                                <p class="text-xs text-gray-500 pt-2">Antes de aprobar, revisa que el pago sí llegó.</p>
                                <div class="flex flex-wrap gap-2 pt-1">
                                    <form method="POST" action="{{ route('admin.ventas.aprobar-pago', $venta->id) }}"
                                          onsubmit="return confirm('¿Aprobar este pago?')">
                                        @csrf
                                        <button class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition">Aprobar pago</button>
                                    </form>
                                    <button type="button" onclick="document.getElementById('formRechazo').classList.toggle('hidden')"
                                            class="px-4 py-2 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 text-sm font-bold transition">Rechazar</button>
                                </div>
                                <form id="formRechazo" method="POST" action="{{ route('admin.ventas.rechazar-pago', $venta->id) }}"
                                      class="{{ $errors->has('motivo_rechazo') ? '' : 'hidden' }} flex flex-col sm:flex-row gap-2 pt-2">
                                    @csrf
                                    <input type="text" name="motivo_rechazo" required minlength="3" maxlength="255" value="{{ old('motivo_rechazo') }}"
                                           placeholder="Motivo (ej. el valor no coincide)"
                                           class="flex-1 rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:border-rose-400">
                                    <button class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold transition">Rechazar comprobante</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @elseif($venta->estado === 'pendiente')
                    <p class="text-sm text-gray-500">El cliente todavía no ha enviado el comprobante.</p>
                @else
                    <p class="text-sm text-gray-500">Sin comprobante.</p>
                @endif

                @php $anteriores = $venta->pagos->where('id', '!=', $pago?->id)->where('estado', 'rechazado')->sortByDesc('id'); @endphp
                @if($anteriores->isNotEmpty())
                    <div class="mt-5 pt-4 border-t border-gray-50">
                        <p class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-2">Comprobantes rechazados</p>
                        <ul class="space-y-1.5 text-xs text-gray-600">
                            @foreach($anteriores as $a)
                                <li>
                                    @if($a->tieneComprobante())<a href="{{ route('comprobantes.ver', $a->id) }}" target="_blank" class="font-semibold text-gray-800 underline">Ver</a> · @endif
                                    {{ $a->fecha_revision?->format('d/m/Y h:i A') }} · {{ $a->revisadoPor?->nombreCompleto() ?? 'Sistema' }} · {{ $a->motivo_rechazo }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>

        @include('partials.historial-venta', ['venta' => $venta])

        @if($puedeGestionar && $venta->estado !== 'cancelada')
        <div class="bg-white rounded-xl border border-rose-100 shadow-sm p-5">
            <h2 class="text-sm font-bold text-rose-700 mb-1">Cancelar venta</h2>
            <p class="text-xs text-gray-500 mb-3">@if($venta->estado === 'pagada')Las unidades vuelven al inventario.@endif</p>
            <form method="POST" action="{{ route('admin.ventas.cancelar', $venta->id) }}" class="flex flex-col sm:flex-row gap-3"
                  onsubmit="return confirm('¿Cancelar esta venta? Queda registrado en la auditoría.')">
                @csrf
                <input type="text" name="motivo" required minlength="3" maxlength="255" placeholder="Motivo de la cancelación"
                       class="flex-1 rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:border-rose-400">
                <button class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold transition">Cancelar venta</button>
            </form>
        </div>
        @endif
    </div>

    <div class="space-y-6">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 text-sm space-y-2">
            <h2 class="text-sm font-bold text-gray-800 mb-1">Información</h2>
            <p><span class="text-gray-400">Cliente:</span> <span class="font-medium text-gray-800">{{ $venta->usuario->primer_nombre ?? '—' }} {{ $venta->usuario->primer_apellido ?? '' }}</span></p>
            <p class="text-gray-500 text-xs">{{ $venta->usuario->correo ?? '' }}</p>
            <p><span class="text-gray-400">Creada:</span> {{ $venta->fecha?->format('d/m/Y H:i') }}</p>
            <p><span class="text-gray-400">Última actualización:</span> {{ $venta->updated_at?->format('d/m/Y H:i') }}</p>
            @if($pago?->estado === 'aprobado' && $pago->fecha_pago)
                <p><span class="text-gray-400">Pagada:</span> {{ $pago->fecha_pago->format('d/m/Y H:i') }}</p>
            @endif
            @if($venta->estado === 'cancelada')
                <div class="rounded-lg bg-rose-50 border border-rose-100 p-3 text-xs text-rose-800 space-y-1">
                    <p class="font-bold">Venta cancelada</p>
                    <p>Fecha: {{ $e?->fecha_cancelacion?->format('d/m/Y H:i') ?? '—' }}</p>
                    <p>Responsable: {{ $e?->canceladoPor ? $e->canceladoPor->primer_nombre . ' ' . $e->canceladoPor->primer_apellido : 'Sistema / cliente' }}</p>
                    <p>Motivo: {{ $e?->motivo_cancelacion ?: '—' }}</p>
                </div>
            @endif
        </div>

        @if($e)
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 text-sm space-y-1.5">
            <h2 class="text-sm font-bold text-gray-800 mb-1">Comprador</h2>
            <p class="text-gray-700">{{ $e->nombre_cliente }}</p>
            <p class="text-gray-500 text-xs">{{ $e->tipo_documento }} {{ $e->numero_documento }}</p>
            <p class="text-gray-500 text-xs">{{ $e->telefono_cliente }} · {{ $e->correo_cliente }}</p>
        </div>
        @endif

        @if($pago)
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 text-sm space-y-1.5">
            <h2 class="text-sm font-bold text-gray-800 mb-1">Pago</h2>
            <p><span class="text-gray-400">Método:</span> {{ $pago->metodoPago?->nombre ?? '—' }}</p>
            <p><span class="text-gray-400">Estado:</span> {{ $pago->estadoEtiqueta() }}</p>
            <p><span class="text-gray-400">Referencia:</span> <span class="font-mono text-xs">{{ $pago->numero_comprobante }}</span></p>
        </div>
        @endif
    </div>
</div>
@endsection
