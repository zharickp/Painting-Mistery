<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pago con comprobante y aprobación por el negocio.
 *
 *  - pago: el cliente sube el comprobante (foto o PDF) de su transferencia y
 *    un Asesor o el Administrador lo aprueba o lo rechaza. Queda quién lo
 *    revisó, cuándo y, si lo rechazó, el motivo.
 *  - venta_historial: cada paso de la venta (creada, comprobante enviado,
 *    pago aprobado o rechazado, cancelada) con la persona que lo hizo.
 *  - metodo_pago: solo quedan activos los que se pagan por transferencia al
 *    número del negocio (Nequi y Daviplata). Los demás no se borran porque
 *    hay pagos anteriores registrados con ellos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pago', function (Blueprint $t) {
            $t->string('comprobante_ruta')->nullable()->after('numero_comprobante');
            $t->timestamp('comprobante_subido_en')->nullable()->after('comprobante_ruta');
            $t->foreignId('revisado_por')->nullable()->after('estado')->constrained('usuario')->nullOnDelete();
            $t->timestamp('fecha_revision')->nullable()->after('revisado_por');
            $t->string('motivo_rechazo', 255)->nullable()->after('fecha_revision');
        });

        Schema::create('venta_historial', function (Blueprint $t) {
            $t->id();
            $t->foreignId('venta_id')->constrained('venta')->cascadeOnDelete();
            $t->string('accion', 30);
            $t->string('descripcion', 255);
            $t->foreignId('usuario_id')->nullable()->constrained('usuario')->nullOnDelete();
            // Nombre y rol de quien lo hizo, guardados aparte por si el usuario se borra o cambia de rol.
            $t->string('usuario_nombre', 120)->nullable();
            $t->string('usuario_rol', 40)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['venta_id', 'created_at']);
        });

        DB::table('metodo_pago')->whereIn('nombre', ['Tarjeta de crédito', 'Tarjeta débito', 'PSE'])
            ->update(['estado' => false, 'updated_at' => now()]);
        DB::table('metodo_pago')->whereIn('nombre', ['Nequi', 'Daviplata'])
            ->update(['estado' => true, 'descripcion' => 'Transferencia al 314 455 7602', 'updated_at' => now()]);

        $this->historialDeVentasAnteriores();
    }

    public function down(): void
    {
        Schema::dropIfExists('venta_historial');

        Schema::table('pago', function (Blueprint $t) {
            $t->dropConstrainedForeignId('revisado_por');
            $t->dropColumn(['comprobante_ruta', 'comprobante_subido_en', 'fecha_revision', 'motivo_rechazo']);
        });

        DB::table('metodo_pago')->whereIn('nombre', ['Tarjeta de crédito', 'Tarjeta débito', 'PSE'])
            ->update(['estado' => true, 'updated_at' => now()]);
    }

    /** Las ventas que ya existían quedan con su historial básico, sacado de lo que ya estaba guardado. */
    private function historialDeVentasAnteriores(): void
    {
        $nombre = "TRIM(u.primer_nombre || ' ' || u.primer_apellido)";

        DB::statement("
            INSERT INTO venta_historial (venta_id, accion, descripcion, usuario_id, usuario_nombre, usuario_rol, created_at)
            SELECT v.id, 'creada', 'Pedido creado', v.usuario_id, {$nombre}, 'Cliente', v.fecha
            FROM venta v LEFT JOIN usuario u ON u.id = v.usuario_id
        ");

        DB::statement("
            INSERT INTO venta_historial (venta_id, accion, descripcion, usuario_id, usuario_nombre, usuario_rol, created_at)
            SELECT v.id, 'aprobado',
                   'Pago aprobado',
                   v.confirmado_por, {$nombre}, NULL,
                   COALESCE((SELECT MAX(p.fecha_pago) FROM pago p WHERE p.venta_id = v.id AND p.estado = 'aprobado'), v.updated_at)
            FROM venta v LEFT JOIN usuario u ON u.id = v.confirmado_por
            WHERE v.estado = 'pagada'
        ");

        DB::statement("
            INSERT INTO venta_historial (venta_id, accion, descripcion, usuario_id, usuario_nombre, usuario_rol, created_at)
            SELECT v.id, 'cancelada', LEFT('Venta cancelada' || COALESCE(': ' || v.motivo_cancelacion, ''), 255),
                   v.cancelado_por, {$nombre}, NULL, COALESCE(v.fecha_cancelacion, v.updated_at)
            FROM venta v LEFT JOIN usuario u ON u.id = v.cancelado_por
            WHERE v.estado = 'cancelada'
        ");
    }
};
