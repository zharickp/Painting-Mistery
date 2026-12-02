<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Traza de una venta: cada paso con la persona que lo hizo y cuándo.
 * Solo se agregan filas; nunca se editan ni se borran.
 */
class VentaHistorial extends Model
{
    protected $table = 'venta_historial';

    public const UPDATED_AT = null;

    protected $fillable = [
        'venta_id',
        'accion',
        'descripcion',
        'usuario_id',
        'usuario_nombre',
        'usuario_rol',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /** Rol que se muestra si alguien tiene varios: el de mayor responsabilidad. */
    private const ORDEN_ROLES = ['Administrador', 'Gerente', 'Asesor', 'Cliente'];

    public static function registrar(Venta $venta, string $accion, string $descripcion, ?Usuario $usuario = null): self
    {
        $rol = null;
        if ($usuario) {
            $roles = $usuario->roles()->pluck('nombre')->all();
            $rol = collect(self::ORDEN_ROLES)->first(fn ($r) => in_array($r, $roles, true));
        }

        return self::create([
            'venta_id'       => $venta->id,
            'accion'         => $accion,
            'descripcion'    => mb_substr($descripcion, 0, 255),
            'usuario_id'     => $usuario?->id,
            'usuario_nombre' => $usuario?->nombreCompleto(),
            'usuario_rol'    => $rol,
        ]);
    }

    public function venta()
    {
        return $this->belongsTo(Venta::class);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class);
    }

    /** Quién lo hizo, para mostrar: "María López (Asesor)" o "Sistema". */
    public function responsable(): string
    {
        if (! $this->usuario_nombre) {
            return 'Sistema';
        }

        return $this->usuario_rol ? "{$this->usuario_nombre} ({$this->usuario_rol})" : $this->usuario_nombre;
    }

    /** Color del punto en la línea de tiempo. */
    public function color(): string
    {
        return match ($this->accion) {
            'aprobado'    => 'bg-emerald-500',
            'rechazado'   => 'bg-rose-500',
            'cancelada'   => 'bg-rose-500',
            'comprobante' => 'bg-sky-500',
            default       => 'bg-slate-400',
        };
    }
}
