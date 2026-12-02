<?php

namespace App\Console\Commands;

use App\Models\Venta;
use App\Services\OrdenEstadoService;
use Illuminate\Console\Command;

/**
 * Cancela las ventas que se crearon pero nunca se pagaron (el cliente llegó a
 * la pantalla de pago y no terminó). Las unidades que la orden tenía apartadas
 * vuelven al inventario para que otros clientes las puedan comprar.
 */
class ExpirarPedidosPendientesCommand extends Command
{
    protected $signature = 'pedidos:expirar-pendientes {--horas=24 : Horas de espera antes de cancelar}';

    protected $description = 'Cancela las ventas sin pagar que superaron el tiempo límite';

    public function handle(): int
    {
        $horas  = (int) $this->option('horas');
        $limite = now()->subHours($horas);

        // Solo ventas de la tienda (con número de orden) que siguen pendientes.
        // No se cancelan las que tienen un comprobante esperando revisión (el
        // cliente ya pagó y falta que el negocio lo verifique), ni las que
        // tuvieron un comprobante rechazado hace menos de ese tiempo (el plazo
        // para subir otro cuenta desde el rechazo).
        $ventas = Venta::whereNotNull('numero_orden')
            ->where('estado', 'pendiente')
            ->where('fecha', '<', $limite)
            ->whereDoesntHave('pagos', fn ($p) => $p
                ->where(fn ($q) => $q->where('estado', 'pendiente')->whereNotNull('comprobante_ruta'))
                ->orWhere('fecha_revision', '>=', $limite))
            ->get();

        $svc = app(OrdenEstadoService::class);

        foreach ($ventas as $venta) {
            $svc->cancelar($venta, null, "Expiración automática: sin comprobante de pago tras {$horas} h", 'expiracion');
        }

        $this->info("Órdenes canceladas por expiración: {$ventas->count()}");
        return self::SUCCESS;
    }
}
