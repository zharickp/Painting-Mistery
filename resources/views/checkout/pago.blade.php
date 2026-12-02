@extends('layouts.guest')
@section('title', 'Pago')

@section('content')
@include('partials.nav')

@php
    $pago      = $venta->pago;
    $metodo    = $pago?->metodoPago?->nombre ?? 'Nequi';
    $total     = '$' . number_format($venta->total, 0, ',', '.');
    $enRevision = $pago?->esperandoRevision();
    $rechazado  = $pago?->estado === 'rechazado';
@endphp

<div class="max-w-2xl mx-auto px-4 py-12">

    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">

        {{-- Cabecera con marca --}}
        <div class="bg-gradient-to-br from-red-600 to-red-800 px-8 py-8 text-center relative overflow-hidden">
            <div class="absolute -right-8 -top-8 w-32 h-32 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
            <div class="absolute -left-8 -bottom-8 w-32 h-32 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>
            <div class="relative">
                <p class="text-white/70 text-[11px] font-bold uppercase tracking-[0.2em]">Pago por {{ $metodo }}</p>
                <h1 class="text-2xl font-extrabold text-white mt-1">{{ $total }}</h1>
                <p class="text-white/80 text-sm mt-1 font-mono">{{ $venta->numero_orden }}</p>
            </div>
        </div>

        <div class="px-6 sm:px-8 py-8 space-y-6">

            @if($rechazado)
                <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-900">
                    <p class="font-bold">Rechazamos tu comprobante</p>
                    <p class="mt-0.5">{{ rtrim($pago->motivo_rechazo, '. ') }}. Sube uno nuevo.</p>
                </div>
            @elseif($enRevision)
                <div class="rounded-xl bg-sky-50 border border-sky-200 px-4 py-3 text-sm text-sky-900">
                    <p class="font-bold">Ya recibimos tu comprobante. Lo estamos revisando.</p>
                    <a href="{{ route('comprobantes.ver', $pago->id) }}" target="_blank" class="inline-block mt-1 font-semibold underline">Ver comprobante</a>
                </div>
            @endif

            {{-- 1. Datos para transferir --}}
            <div class="flex gap-4">
                <span class="shrink-0 h-7 w-7 rounded-full bg-red-600 text-white text-sm font-bold flex items-center justify-center">1</span>
                <div class="flex-1">
                    <p class="font-semibold text-slate-800">Transfiere {{ $total }} por {{ $metodo }}</p>
                    <div class="mt-2 flex items-center justify-between gap-3 bg-slate-50 border border-slate-200 rounded-xl px-4 py-3">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Número de Painting Mistery</p>
                            <p class="text-lg font-black text-slate-800 tracking-wide" id="numeroNegocio">{{ $numeroNegocio }}</p>
                        </div>
                        <button type="button" onclick="navigator.clipboard?.writeText('{{ str_replace(' ', '', $numeroNegocio) }}'); this.textContent='Copiado';"
                                class="text-xs font-bold text-red-600 hover:text-red-700 border border-red-200 hover:bg-red-50 px-3 py-1.5 rounded-lg transition">Copiar</button>
                    </div>
                </div>
            </div>

            {{-- 2. Pantallazo --}}
            <div class="flex gap-4">
                <span class="shrink-0 h-7 w-7 rounded-full bg-red-600 text-white text-sm font-bold flex items-center justify-center">2</span>
                <p class="font-semibold text-slate-800 pt-0.5">Toma un pantallazo del pago</p>
            </div>

            {{-- 3. Subir comprobante --}}
            <div class="flex gap-4">
                <span class="shrink-0 h-7 w-7 rounded-full bg-red-600 text-white text-sm font-bold flex items-center justify-center">3</span>
                <form method="POST" action="{{ route('checkout.comprobante', $venta->numero_orden) }}" enctype="multipart/form-data" class="flex-1 space-y-3">
                    @csrf
                    <p class="font-semibold text-slate-800">Sube el comprobante</p>

                    <label for="comprobante" id="zonaComprobante"
                           class="flex flex-col items-center justify-center gap-1 border-2 border-dashed border-slate-300 hover:border-red-400 rounded-xl px-4 py-6 text-center cursor-pointer transition">
                        <svg class="h-8 w-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span id="nombreComprobante" class="text-sm font-semibold text-slate-700">Elegir foto o PDF</span>
                        <span class="text-xs text-slate-400">JPG, PNG, WEBP o PDF · máximo 5 MB</span>
                    </label>
                    <input type="file" id="comprobante" name="comprobante" accept="image/jpeg,image/png,image/webp,application/pdf" required class="sr-only"
                           onchange="document.getElementById('nombreComprobante').textContent = this.files[0]?.name || 'Elegir foto o PDF'">

                    @error('comprobante')
                        <p class="text-sm text-rose-600">{{ $message }}</p>
                    @enderror

                    <button type="submit"
                            class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-3.5 rounded-xl text-sm transition shadow-md shadow-red-900/10">
                        {{ $enRevision ? 'Cambiar comprobante' : 'Enviar comprobante' }}
                    </button>
                </form>
            </div>

            <a href="{{ route('mi-cuenta.pedido', $venta->id) }}"
               class="block text-center text-sm font-semibold text-slate-500 hover:text-slate-700">
                Lo envío más tarde
            </a>
        </div>

        <div class="border-t border-slate-100 px-8 py-4 bg-slate-50/50">
            <p class="text-[11px] text-slate-400 text-center">
                Tienes 24 horas para enviar el comprobante. Después, el pedido se cancela.
            </p>
        </div>
    </div>
</div>

@include('partials.footer')
{{-- El carrito y la lista de deseos del menú también funcionan en esta página --}}
@include('partials.carrito-wishlist-modales')
@include('partials.tienda-scripts')
@endsection
