<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pago extends Model
{
    protected $table = 'pago';

    protected $fillable = [
        'venta_id',
        'metodo_pago_id',
        'numero_comprobante',
        'comprobante_ruta',
        'comprobante_subido_en',
        'valor',
        'fecha_pago',
        'estado',
        'revisado_por',
        'fecha_revision',
        'motivo_rechazo',
    ];

    protected $casts = [
        'valor'                 => 'decimal:2',
        'fecha_pago'            => 'datetime',
        'comprobante_subido_en' => 'datetime',
        'fecha_revision'        => 'datetime',
    ];

    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'aprobado'  => 'Aprobado',
        'rechazado' => 'Rechazado',
    ];

    /** Carpeta (dentro de storage/app) donde quedan los comprobantes. No es pública. */
    public const CARPETA_COMPROBANTES = 'comprobantes';

    public function estadoEtiqueta(): string
    {
        if ($this->estado === 'pendiente') {
            return $this->tieneComprobante() ? 'En verificación' : 'Sin comprobante';
        }

        return self::ESTADOS[$this->estado] ?? ucfirst((string) $this->estado);
    }

    public function tieneComprobante(): bool
    {
        return (bool) $this->comprobante_ruta;
    }

    /** El comprobante está esperando que el negocio lo revise. */
    public function esperandoRevision(): bool
    {
        return $this->estado === 'pendiente' && $this->tieneComprobante();
    }

    public function comprobanteEsPdf(): bool
    {
        return str_ends_with(strtolower((string) $this->comprobante_ruta), '.pdf');
    }

    public function comprobanteRutaCompleta(): string
    {
        return storage_path('app/' . $this->comprobante_ruta);
    }

    // 🔗 Relación con venta
    public function venta()
    {
        return $this->belongsTo(Venta::class);
    }

    // 🔗 Relación con método de pago
    public function metodoPago()
    {
        return $this->belongsTo(MetodoPago::class);
    }

    /** Asesor o Administrador que aprobó o rechazó el pago. */
    public function revisadoPor()
    {
        return $this->belongsTo(Usuario::class, 'revisado_por');
    }
}
