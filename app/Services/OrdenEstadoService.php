<?php

namespace App\Services;

use App\Models\Inscripcion;
use App\Models\MetodoPago;
use App\Models\Pago;
use App\Models\Usuario;
use App\Models\Venta;
use App\Models\VentaHistorial;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Único punto de cambio de estado de una venta.
 *
 *   pendiente -> pendiente   (registrarComprobante: el cliente sube su comprobante)
 *   pendiente -> pendiente   (rechazarPago: el comprobante no sirve, puede subir otro)
 *   pendiente -> pagada      (confirmarPago: un Asesor o el Administrador lo aprueba)
 *   pendiente -> cancelada   (cancelar)
 *   pagada    -> cancelada   (cancelar: devuelve el stock)
 *
 * Cada intento de pago queda en la tabla `pago` con su comprobante y quién lo
 * revisó. Cada paso queda además en `venta_historial` (la traza de la venta).
 * Inventario: las unidades se apartan (se descuentan) al crear la orden en el
 * checkout, así nadie más puede comprarlas mientras el cliente paga. Al
 * cancelar (a mano o porque venció) se devuelven. venta.inventario_descontado
 * dice si esa venta tiene unidades descontadas.
 * Cursos: al pagar, la inscripción de la venta queda confirmada; al cancelar,
 * queda cancelada y el cupo se libera.
 */
class OrdenEstadoService
{
    /**
     * @param int|null $metodoPagoId Método con el que se pagó. Si es null se usa el que
     *                               el cliente eligió en su pago pendiente (confirmación
     *                               manual desde el panel).
     * @throws \App\Exceptions\StockInsuficienteException si la orden no tenía
     *         unidades apartadas y ya no alcanzan (no cambia nada).
     */
    public function confirmarPago(Venta $venta, ?Usuario $actor = null, string $origen = 'sistema', ?int $metodoPagoId = null): bool
    {
        $venta = Venta::with('detalleProductos.producto.inventario')->findOrFail($venta->id);

        if ($venta->estado !== 'pendiente') {
            return false;
        }

        $hecho = DB::transaction(function () use (&$venta, $actor, $metodoPagoId) {
            // Se bloquea la venta y se vuelve a leer: si al mismo tiempo alguien
            // la canceló (el cliente, otro asesor o el vencimiento de 24 h),
            // no se aprueba encima.
            if (! $this->bloquear($venta, 'pendiente')) {
                return false;
            }

            $pago = $venta->pagos()->where('estado', 'pendiente')->latest('id')->first();

            if (! $pago) {
                $pago = new Pago([
                    'venta_id'           => $venta->id,
                    'numero_comprobante' => $this->nuevoComprobante($venta),
                    'valor'              => $venta->total,
                ]);
            }

            $pago->metodo_pago_id = $metodoPagoId
                ?? $pago->metodo_pago_id
                ?? MetodoPago::where('estado', true)->orderBy('id')->value('id');
            // Órdenes viejas, creadas antes de apartar el stock: se descuenta
            // ahora, revisando que alcance. Si no alcanza, no se confirma nada.
            if (! $venta->inventario_descontado) {
                InventarioService::descontar(InventarioService::cantidadesDe($venta));
            }

            $pago->estado         = 'aprobado';
            $pago->fecha_pago     = now();
            $pago->revisado_por   = $actor?->id;
            $pago->fecha_revision = now();
            $pago->motivo_rechazo = null;
            $pago->save();

            // Sin eventos: la auditoría de este cambio se registra abajo con más detalle.
            Venta::withoutEvents(fn () => $venta->forceFill([
                'estado'                => 'pagada',
                'confirmado_por'        => $actor?->id,
                'fecha_cancelacion'     => null,
                'cancelado_por'         => null,
                'motivo_cancelacion'    => null,
                'inventario_descontado' => true,
            ])->save());

            // Las inscripciones a los cursos de esta venta quedan confirmadas.
            Inscripcion::whereKey($this->inscripcionesDe($venta)->where('estado', 'pendiente')->modelKeys())
                ->update(['estado' => 'confirmada', 'updated_at' => now()]);

            VentaHistorial::registrar($venta, 'aprobado', 'Pago aprobado', $actor);

            return true;
        });

        if (! $hecho) {
            return false;
        }

        $this->auditar($venta, 'pendiente', 'pagada', $origen, $actor, null);

        return true;
    }

    public function cancelar(Venta $venta, ?Usuario $actor = null, ?string $motivo = null, string $origen = 'sistema'): bool
    {
        $venta = Venta::with('detalleProductos.producto.inventario')->findOrFail($venta->id);

        if ($venta->estado === 'cancelada') {
            return false;
        }

        $anterior = DB::transaction(function () use (&$venta, $actor, $motivo) {
            // Se bloquea la venta y se vuelve a leer: así dos cancelaciones al
            // mismo tiempo no devuelven dos veces las unidades al inventario.
            if (! $this->bloquear($venta, 'pendiente', 'pagada')) {
                return null;
            }
            $anterior = $venta->estado;

            // Un pago que seguía pendiente queda rechazado.
            $venta->pagos()->where('estado', 'pendiente')->update([
                'estado'     => 'rechazado',
                'updated_at' => now(),
            ]);

            // Las unidades que la venta tenía apartadas o vendidas vuelven al inventario.
            if ($venta->inventario_descontado) {
                InventarioService::devolver(InventarioService::cantidadesDe($venta));
            }

            Venta::withoutEvents(fn () => $venta->forceFill([
                'estado'                => 'cancelada',
                'fecha_cancelacion'     => now(),
                'cancelado_por'         => $actor?->id,
                'motivo_cancelacion'    => $motivo ? mb_substr($motivo, 0, 255) : null,
                'inventario_descontado' => false,
            ])->save());

            Inscripcion::whereKey($this->inscripcionesDe($venta)->whereIn('estado', ['pendiente', 'confirmada'])->modelKeys())
                ->update(['estado' => 'cancelada', 'updated_at' => now()]);

            VentaHistorial::registrar($venta, 'cancelada', 'Venta cancelada' . ($motivo ? ": {$motivo}" : ''), $actor);

            return $anterior;
        });

        if ($anterior === null) {
            return false;
        }

        $this->auditar($venta, $anterior, 'cancelada', $origen, $actor, $motivo);

        return true;
    }

    /**
     * El cliente sube el comprobante de su transferencia. La venta sigue
     * pendiente hasta que alguien del negocio lo revise. Si ya había un
     * comprobante esperando revisión, se reemplaza; si el anterior fue
     * rechazado, se abre un intento de pago nuevo (el rechazado queda guardado).
     */
    public function registrarComprobante(Venta $venta, UploadedFile $archivo, Usuario $cliente): Pago
    {
        if ($venta->estado !== 'pendiente') {
            throw new DomainException('Esta compra ya no está pendiente de pago.');
        }

        $nombre = $venta->numero_orden . '-' . now()->format('YmdHis') . '-' . Str::lower(Str::random(6))
            . '.' . str_replace('jpeg', 'jpg', $archivo->guessExtension() ?: 'jpg');
        $ruta = $archivo->storeAs(Pago::CARPETA_COMPROBANTES, $nombre, ['disk' => 'comprobantes']);

        $pago = DB::transaction(function () use (&$venta, $ruta, $cliente) {
            if (! $this->bloquear($venta, 'pendiente')) {
                @unlink(storage_path('app/' . $ruta));
                throw new DomainException('Esta compra ya no está pendiente de pago.');
            }

            $anterior = $venta->pagos()->latest('id')->first();
            $pago     = $anterior && $anterior->estado === 'pendiente' ? $anterior : null;
            $reemplaza = $pago?->tieneComprobante();

            if (! $pago) {
                $pago = new Pago([
                    'venta_id'           => $venta->id,
                    'metodo_pago_id'     => $anterior?->metodo_pago_id
                        ?? MetodoPago::where('estado', true)->orderBy('id')->value('id'),
                    'numero_comprobante' => $this->nuevoComprobante($venta),
                    'valor'              => $venta->total,
                    'estado'             => 'pendiente',
                ]);
            }

            $viejo = $pago->comprobante_ruta;
            $pago->comprobante_ruta      = $ruta;
            $pago->comprobante_subido_en = now();
            $pago->save();

            // El que reemplazó (sin haber sido revisado) ya no sirve.
            if ($viejo) {
                @unlink(storage_path('app/' . $viejo));
            }

            VentaHistorial::registrar($venta, 'comprobante', $reemplaza ? 'Cambió el comprobante' : 'Envió el comprobante', $cliente);

            return $pago;
        });

        AuditoriaService::registrar([
            'accion'            => 'actualizado',
            'modulo'            => 'Venta',
            'registro_afectado' => $venta->id,
            'nombre_registro'   => $venta->numero_orden,
            'descripcion'       => "El cliente subió el comprobante de pago de la venta {$venta->numero_orden}",
        ]);

        return $pago;
    }

    /**
     * El comprobante no corresponde (valor distinto, no llegó la plata, imagen
     * ilegible...). La venta sigue pendiente para que el cliente suba otro.
     */
    public function rechazarPago(Venta $venta, Usuario $actor, string $motivo): void
    {
        DB::transaction(function () use (&$venta, $actor, $motivo) {
            $pago = $this->bloquear($venta, 'pendiente') ? $venta->pago()->first() : null;

            if (! $pago?->esperandoRevision()) {
                throw new DomainException('Esta venta no tiene un comprobante esperando revisión.');
            }

            $pago->update([
                'estado'         => 'rechazado',
                'revisado_por'   => $actor->id,
                'fecha_revision' => now(),
                'motivo_rechazo' => mb_substr($motivo, 0, 255),
            ]);

            VentaHistorial::registrar($venta, 'rechazado', "Comprobante rechazado: {$motivo}", $actor);
        });

        AuditoriaService::registrar([
            'accion'             => 'actualizado',
            'modulo'             => 'Venta',
            'registro_afectado'  => $venta->id,
            'nombre_registro'    => $venta->numero_orden,
            'descripcion'        => "Rechazó el comprobante de pago de la venta {$venta->numero_orden}. Motivo: {$motivo}",
            'valores_anteriores' => ['pago' => 'pendiente'],
            'valores_nuevos'     => ['pago' => 'rechazado', 'motivo' => $motivo],
        ]);
    }

    /**
     * Bloquea la fila de la venta hasta que termine la transacción y la vuelve a
     * leer. Devuelve false si ya no está en uno de los estados indicados.
     */
    private function bloquear(Venta &$venta, string ...$estados): bool
    {
        Venta::whereKey($venta->id)->lockForUpdate()->first();
        $venta = Venta::with('detalleProductos.producto.inventario')->findOrFail($venta->id);

        return in_array($venta->estado, $estados, true);
    }

    /**
     * Inscripciones que se pagan con esta venta: de las del mismo cliente para
     * los cursos de su detalle_venta_curso, solo las que van con esta venta
     * (si tomó el curso antes, esa inscripción vieja no se toca).
     */
    private function inscripcionesDe(Venta $venta)
    {
        $cursos = $venta->detalleCursos()->pluck('curso_id');

        return Inscripcion::where('usuario_id', $venta->usuario_id)
            ->whereHas('cursoFecha', fn ($q) => $q->whereIn('curso_id', $cursos))
            ->get()
            ->filter(fn (Inscripcion $i) => $i->ventaActual()?->id === $venta->id);
    }

    public function nuevoComprobante(Venta $venta): string
    {
        return 'PAGO-' . str_pad((string) $venta->id, 6, '0', STR_PAD_LEFT) . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    private function auditar(Venta $venta, string $anterior, string $nuevo, string $origen, ?Usuario $actor, ?string $motivo): void
    {
        $etq = fn (string $e) => Venta::ESTADOS_ORDEN[$e] ?? ucfirst($e);

        $texto = "Venta {$venta->numero_orden} cambió de {$etq($anterior)} a {$etq($nuevo)}.";
        if ($motivo) {
            $texto .= " Motivo: {$motivo}";
        }

        $datos = [
            'accion'             => 'actualizado',
            'modulo'             => 'Venta',
            'registro_afectado'        => $venta->id,
            'nombre_registro'  => $venta->numero_orden,
            'descripcion'        => $texto . " (origen: {$origen})",
            'valores_anteriores' => ['estado' => $anterior],
            'valores_nuevos'     => array_filter(['estado' => $nuevo, 'motivo' => $motivo], fn ($v) => $v !== null),
        ];

        // Sin sesión (tarea programada) el actor queda vacío y el origen lo explica.
        if ($actor) {
            $datos += [
                'usuario_id'     => $actor->id,
                'usuario_nombre' => trim($actor->primer_nombre . ' ' . $actor->primer_apellido),
                'usuario_correo' => $actor->correo,
            ];
        }

        AuditoriaService::registrar($datos);
    }
}
