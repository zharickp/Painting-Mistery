<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\StockInsuficienteException;
use App\Http\Controllers\Controller;
use App\Models\Venta;
use App\Services\OrdenEstadoService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VentaController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar', ''));
        $estado = $request->query('estado');
        $fecha  = $request->query('fecha');

        $ventas = Venta::with(['usuario', 'pago'])
            ->when($buscar !== '', function ($q) use ($buscar) {
                // "#0015", "15" o "PM-ORD-000015" encuentran la orden; también cliente y correo.
                $numero = ltrim(Str::of($buscar)->replace('#', '')->trim()->toString(), '0');
                $q->where(function ($sub) use ($buscar, $numero) {
                    $sub->where('numero_orden', 'ilike', "%{$buscar}%")
                        ->orWhere('nombre_cliente', 'ilike', "%{$buscar}%")
                        ->orWhereHas('usuario', fn ($u) => $u->where('primer_nombre', 'ilike', "%{$buscar}%")
                            ->orWhere('primer_apellido', 'ilike', "%{$buscar}%")
                            ->orWhere('correo', 'ilike', "%{$buscar}%"));
                    if ($numero !== '' && ctype_digit($numero)) {
                        $sub->orWhere('venta.id', (int) $numero);
                    }
                });
            })
            ->when(array_key_exists((string) $estado, Venta::ESTADOS_ORDEN), fn ($q) => $q->where('estado', $estado))
            ->when($estado === 'verificar', fn ($q) => $q->porVerificar())
            ->when($fecha, fn ($q) => $q->whereDate('fecha', $fecha))
            ->orderByDesc('fecha')
            ->paginate(15)
            ->withQueryString();

        $conteos = Venta::selectRaw('estado, count(*) as n')->groupBy('estado')->pluck('n', 'estado');
        $porVerificar = Venta::porVerificar()->count();

        return view('admin.ventas', compact('ventas', 'buscar', 'estado', 'fecha', 'conteos', 'porVerificar'));
    }

    public function show(int $ventaId): View
    {
        $venta = Venta::with([
            'canceladoPor', 'usuario', 'detalleProductos.producto', 'detalleCursos.curso',
            'pago.metodoPago', 'pago.revisadoPor', 'pagos.revisadoPor', 'historial',
        ])->findOrFail($ventaId);

        return view('admin.venta-detalle', compact('venta'));
    }

    /**
     * Un Asesor o el Administrador revisó el comprobante y la plata sí llegó:
     * la venta queda pagada y se guarda quién lo aprobó.
     */
    public function aprobarPago(int $ventaId, OrdenEstadoService $svc): RedirectResponse
    {
        $venta = Venta::with('pago')->findOrFail($ventaId);

        if ($venta->estado !== 'pendiente') {
            return back()->with('error', 'Solo se puede aprobar el pago de una venta pendiente.');
        }
        if (! $venta->pago?->esperandoRevision()) {
            return back()->with('error', 'El cliente todavía no ha subido el comprobante de pago.');
        }

        try {
            if (! $svc->confirmarPago($venta, auth()->user(), 'panel administrativo')) {
                return back()->with('error', 'No se aprobó: la venta cambió de estado mientras tanto.');
            }
        } catch (StockInsuficienteException $e) {
            return back()->with('error', 'No se puede aprobar: ' . $e->getMessage());
        }

        return back()->with('success', "Pago aprobado. La venta {$venta->numero_orden} quedó como Pagada.");
    }

    /** El comprobante no corresponde: el cliente ve el motivo y puede subir otro. */
    public function rechazarPago(Request $request, int $ventaId, OrdenEstadoService $svc): RedirectResponse
    {
        $data = $request->validate(
            ['motivo_rechazo' => ['required', 'string', 'min:3', 'max:255']],
            ['motivo_rechazo.required' => 'Escribe por qué se rechaza el comprobante.']
        );

        $venta = Venta::findOrFail($ventaId);

        try {
            $svc->rechazarPago($venta, auth()->user(), $data['motivo_rechazo']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Comprobante rechazado. El cliente puede subir otro.');
    }

    public function cancelar(Request $request, int $ventaId, OrdenEstadoService $svc): RedirectResponse
    {
        $data = $request->validate(['motivo' => ['required', 'string', 'min:3', 'max:255']]);

        $venta = Venta::findOrFail($ventaId);

        if ($venta->estado === 'cancelada') {
            return back()->with('error', 'La orden ya estaba cancelada.');
        }

        try {
            $svc->cancelar($venta, auth()->user(), $data['motivo'], 'panel administrativo');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Orden {$venta->numero_orden} cancelada. Se conserva en el historial.");
    }

    public function orden(int $ventaId): View
    {
        $venta = Venta::with(['usuario', 'detalleProductos.producto', 'detalleCursos.curso', 'pago.metodoPago', 'pago.revisadoPor', 'historial'])->findOrFail($ventaId);

        abort_unless($venta->numero_orden, 404);

        $volver = route('admin.ventas.show', $venta->id);

        return view('cliente.orden-venta', compact('venta', 'volver'));
    }
}
