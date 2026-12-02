<?php

namespace App\Http\Controllers;

use App\Models\Pago;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Muestra el comprobante de pago que subió un cliente. Los archivos no están en
 * una carpeta pública: solo los ve el cliente dueño de la compra y el personal
 * (Administrador, Asesor y Gerente).
 */
class ComprobanteController extends Controller
{
    public function ver(Pago $pago): BinaryFileResponse
    {
        $usuario = auth()->user();
        $esDueno = $pago->venta?->usuario_id === $usuario->id;

        abort_unless($esDueno || $usuario->tieneRol('Administrador', 'Asesor', 'Gerente'), 403);
        abort_unless($pago->tieneComprobante() && is_file($pago->comprobanteRutaCompleta()), 404);

        return response()->file($pago->comprobanteRutaCompleta(), [
            'Content-Disposition'    => 'inline; filename="comprobante-' . ($pago->venta?->numero_orden ?? $pago->id) . '.' . pathinfo($pago->comprobante_ruta, PATHINFO_EXTENSION) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, no-store',
        ]);
    }
}
