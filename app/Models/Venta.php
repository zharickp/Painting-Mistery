<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class Venta extends Model
{
    use Auditable;

    protected string $auditoriaTipo = 'Venta';

    /**
     * Etiqueta para la auditoría: número de orden o, si aún no se asigna
     * (justo al crear la venta), el id.
     */
    public function auditoriaEtiqueta(): ?string
    {
        return $this->numero_orden ?: ('#' . $this->id);
    }

    protected $table = 'venta';

    protected $fillable = [
        'usuario_id',
        'total',
        'estado',
        'fecha',
        'numero_orden',
        // Datos del comprador (se congelan al crear la venta)
        'nombre_cliente',
        'telefono_cliente',
        'correo_cliente',
        'tipo_documento',
        'numero_documento',
        // Trazabilidad
        'fecha_cancelacion',
        'cancelado_por',
        'motivo_cancelacion',
        'confirmado_por',
    ];

    protected $casts = [
        'total'           => 'decimal:2',
        'fecha'           => 'datetime',
        'fecha_cancelacion' => 'datetime',
        'inventario_descontado' => 'boolean',
    ];

    // ─── Relaciones ────────────────────────────────────────────

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    public function detalleProductos()
    {
        return $this->hasMany(DetalleVentaProducto::class);
    }

    public function detalleCursos()
    {
        return $this->hasMany(DetalleVentaCurso::class);
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class);
    }

    /** Último intento de pago (el vigente). */
    public function pago()
    {
        return $this->hasOne(Pago::class)->latestOfMany();
    }

    public function canceladoPor()
    {
        return $this->belongsTo(Usuario::class, 'cancelado_por');
    }

    public function confirmadoPor()
    {
        return $this->belongsTo(Usuario::class, 'confirmado_por');
    }

    /** Traza de la venta, del paso más antiguo al más reciente. */
    public function historial()
    {
        return $this->hasMany(VentaHistorial::class)->orderBy('created_at')->orderBy('id');
    }

    // ─── Estado de la orden (fuente única: venta.estado) ───────

    public const ESTADOS_ORDEN = [
        'pendiente' => 'Pendiente',
        'pagada'    => 'Pagada',
        'cancelada' => 'Cancelada',
    ];

    public function scopePagadas($query)
    {
        return $query->where('estado', 'pagada');
    }

    /**
     * Día en que se pagó la venta (fecha del pago aprobado). Los reportes
     * cuentan el dinero ese día y no el día en que se hizo el pedido.
     * Si una venta vieja no tiene la fecha del pago, se usa la del pedido.
     */
    public const FECHA_PAGO_SQL = "COALESCE((SELECT MAX(pago.fecha_pago) FROM pago WHERE pago.venta_id = venta.id AND pago.estado = 'aprobado'), venta.fecha)";

    /** Ventas pagadas cuyo pago se hizo entre esas dos fechas. */
    public function scopePagadasEntre($query, $desde, $hasta)
    {
        return $query->where('estado', 'pagada')
            ->whereRaw(self::FECHA_PAGO_SQL . ' BETWEEN ? AND ?', [$desde, $hasta]);
    }

    /**
     * Pendiente con el comprobante ya enviado: falta que un Asesor o el
     * Administrador lo revise.
     */
    public function enVerificacion(): bool
    {
        return $this->estado === 'pendiente' && (bool) $this->pago?->esperandoRevision();
    }

    /** Ventas pendientes cuyo último pago tiene comprobante sin revisar. */
    public function scopePorVerificar($query)
    {
        return $query->where('estado', 'pendiente')->whereHas('pagos', fn ($p) => $p
            ->where('estado', 'pendiente')
            ->whereNotNull('comprobante_ruta'));
    }

    public function estadoEtiqueta(): string
    {
        if ($this->estado === 'pendiente') {
            return $this->enVerificacion() ? 'En verificación' : 'Pendiente de pago';
        }

        return self::ESTADOS_ORDEN[$this->estado] ?? ucfirst((string) $this->estado);
    }

    /** Amarillo = falta el pago, azul = en verificación, verde = pagada, rojo = cancelada (siempre con el texto). */
    public function estadoColor(): string
    {
        if ($this->enVerificacion()) {
            return 'bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-400';
        }

        return match ($this->estado) {
            'pagada'    => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
            'cancelada' => 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400',
            default     => 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
        };
    }

    public function estadoPunto(): string
    {
        if ($this->enVerificacion()) {
            return 'bg-sky-500';
        }

        return match ($this->estado) {
            'pagada'    => 'bg-emerald-500',
            'cancelada' => 'bg-rose-500',
            default     => 'bg-amber-500',
        };
    }

    /**
     * Venta cancelada automáticamente porque nunca se pagó
     * (ver ExpirarPedidosPendientesCommand).
     */
    public function estaExpirada(): bool
    {
        return $this->estado === 'cancelada'
            && str_starts_with((string) $this->motivo_cancelacion, 'Expiración automática');
    }
}
