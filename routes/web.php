<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\TiendaController;
use App\Http\Controllers\ProductoController as PublicProductoController;
use App\Http\Controllers\Admin\RolesController;
use App\Http\Controllers\Admin\CategoriaProductoController;
use App\Http\Controllers\Admin\TipoIvaController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\ProductoController;
use App\Http\Controllers\Admin\CursoController;
use App\Http\Controllers\Admin\InscripcionController as AdminInscripcionController;
use App\Http\Controllers\InscripcionController;
use App\Http\Controllers\Admin\VentaController as AdminVentaController;
use App\Http\Controllers\Admin\InventarioController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\Admin\AuditoriaController;
use App\Http\Controllers\Admin\RespaldoController;
use App\Http\Controllers\CarritoController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ClienteDashboardController;
use App\Http\Controllers\ResenaController;
use App\Http\Controllers\Admin\ResenaController as AdminResenaController;
// ─── Landing ──────────────────────────────────────────────────────────────────
Route::get('/', [LandingController::class, 'index'])->name('inicio');
Route::get('/nosotros', [LandingController::class, 'nosotros'])->name('nosotros');
Route::get('/contacto', [LandingController::class, 'contacto'])->name('contacto');
Route::get('/politica-de-privacidad', [LandingController::class, 'privacidad'])->name('privacidad');
Route::get('/cursos', [LandingController::class, 'academia'])->name('academia');
Route::redirect('/academia', '/cursos', 301);
// Página para elegir fecha y método de pago (si no hay sesión, primero pide iniciarla).
Route::get('/cursos/{curso}/inscribirse', [InscripcionController::class, 'create'])
    ->whereNumber('curso')->name('cursos.inscripcion');


// ─── Tienda pública ───────────────────────────────────────────────────────────
Route::get('/tienda', [TiendaController::class, 'index'])->name('tienda.index');
Route::get('/tienda/existencias', [TiendaController::class, 'existencias'])
    ->middleware('throttle:60,1')->name('tienda.existencias');
Route::get('/productos/{producto}', [PublicProductoController::class, 'show'])->name('producto.show');

// ── Reseña (solo clientes con sesión: queda ligada al usuario) ───────────
Route::post('/resenas', [ResenaController::class, 'store'])
    ->middleware(['auth', 'role:Cliente', 'throttle:10,1'])
    ->name('resenas.store');

// ─── Invitados ────────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login',    [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login',   [AuthenticatedSessionController::class, 'store']);

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);

    Route::get('/forgot-password',  [ForgotPasswordController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendCode'])->name('password.sendCode');

    Route::get('/reset-password',   [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password/verificar', [ForgotPasswordController::class, 'verificarCodigo'])->name('password.verify');
    Route::post('/reset-password',  [ForgotPasswordController::class, 'reset'])->name('password.update');
});

// ─── Logout ───────────────────────────────────────────────────────────────────
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// ─── Verificación de email ────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/verify-email',   [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/verify-email',  [EmailVerificationController::class, 'verify'])->name('verification.verify');
    Route::post('/verify-resend', [EmailVerificationController::class, 'resend'])->name('verification.resend');
});

// ─── Rutas protegidas ─────────────────────────────────────────────────────────
Route::middleware(['auth', 'email.verified'])->group(function () {

    // Comprobante de pago que subió el cliente (lo ve el dueño de la compra y el personal).
    Route::get('/comprobantes/{pago}', [\App\Http\Controllers\ComprobanteController::class, 'ver'])
        ->whereNumber('pago')->name('comprobantes.ver');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ── Solo Administrador ────────────────────────────────────────────────────
    Route::prefix('admin')->name('admin.')->middleware('role:Administrador')->group(function () {
        // Reseñas: solo el Administrador las ve y las activa o desactiva (no se eliminan).
        Route::get('resenas',               [AdminResenaController::class, 'index'])->name('resenas.index');
        Route::post('resenas/{resena}/toggle', [AdminResenaController::class, 'toggleEstado'])->name('resenas.toggle');


        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::get('/usuarios/create', [UsuarioController::class, 'create'])->name('usuarios.create');  // antes de {usuario}
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::get('/usuarios/{usuario}/edit', [UsuarioController::class, 'edit'])->name('usuarios.edit');
        Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::post('/usuarios/{usuario}/toggle', [UsuarioController::class, 'toggleEstado'])->name('usuarios.toggle');

        Route::get('/roles',    [RolesController::class, 'index'])->name('roles');
        Route::post('/roles/{usuario}/update-role', [RolesController::class, 'updateRole'])->name('roles.update');

        Route::resource('categorias', CategoriaProductoController::class)->except(['index', 'show', 'destroy']);
        Route::post('categorias/{categoria}/toggle', [CategoriaProductoController::class, 'toggleEstado'])->name('categorias.toggle');

        Route::resource('tipo-iva', TipoIvaController::class)->except(['index', 'show', 'destroy']);
        Route::post('tipo-iva/{tipo_iva}/toggle', [TipoIvaController::class, 'toggleEstado'])->name('tipo-iva.toggle');

        Route::resource('banners', BannerController::class)->except(['show']);
        Route::post('banners/{banner}/toggle', [BannerController::class, 'toggleEstado'])->name('banners.toggle');

        // Copias de seguridad — solo Administrador
        Route::get('/respaldos',            [RespaldoController::class, 'index'])->name('respaldos.index');
        Route::post('/respaldos',           [RespaldoController::class, 'store'])->name('respaldos.store');
        Route::get('/respaldos/{nombre}',   [RespaldoController::class, 'download'])->name('respaldos.download');
        Route::delete('/respaldos/{nombre}',[RespaldoController::class, 'destroy'])->name('respaldos.destroy');
        Route::post('/respaldos/{nombre}/restaurar', [RespaldoController::class, 'restaurar'])->name('respaldos.restaurar');

    });

    // ── Admin + Gerente + Asesor: AUDITORÍA (solo consulta) ───────────────────
    Route::prefix('admin')->name('admin.')->middleware('role:Administrador,Gerente')->group(function () {
        Route::get('/auditoria',              [AuditoriaController::class, 'index'])->name('auditoria.index');
        // Categorías y tipos de IVA: el Gerente los consulta; crear/editar sigue siendo solo del Administrador.
        Route::get('categorias',              [CategoriaProductoController::class, 'index'])->name('categorias.index');
        Route::get('tipo-iva',                [TipoIvaController::class, 'index'])->name('tipo-iva.index');
        Route::get('/auditoria/{auditoria}',  [AuditoriaController::class, 'show'])->name('auditoria.show');
    });

    // ── Escritura de catálogo e inventario: SOLO Administrador y Asesor ───────
    Route::prefix('admin')->name('admin.')->middleware('role:Administrador,Asesor')->group(function () {
        Route::get('productos/create',            [ProductoController::class, 'create'])->name('productos.create');
        Route::post('productos',                  [ProductoController::class, 'store'])->name('productos.store');
        Route::get('productos/{producto}/edit',   [ProductoController::class, 'edit'])->name('productos.edit');
        Route::put('productos/{producto}',        [ProductoController::class, 'update'])->name('productos.update');
        Route::patch('productos/{producto}',      [ProductoController::class, 'update']);
        Route::post('productos/{producto}/toggle',[ProductoController::class, 'toggleEstado'])->name('productos.toggle');
        Route::delete('productos/{producto}/imagenes/{imagen}', [ProductoController::class, 'eliminarImagen'])->name('productos.imagenes.destroy');
        Route::delete('productos/{producto}/colores/{color}',   [ProductoController::class, 'eliminarColor'])->name('productos.colores.destroy');

        Route::get('cursos/create',            [CursoController::class, 'create'])->name('cursos.create');
        Route::post('cursos',                  [CursoController::class, 'store'])->name('cursos.store');
        Route::get('cursos/{curso}/edit',      [CursoController::class, 'edit'])->name('cursos.edit');
        Route::put('cursos/{curso}',           [CursoController::class, 'update'])->name('cursos.update');
        Route::patch('cursos/{curso}',         [CursoController::class, 'update']);
        Route::post('cursos/{curso}/toggle',   [CursoController::class, 'toggleEstado'])->name('cursos.toggle');
        Route::post('cursos/{curso}/fechas',   [CursoController::class, 'agregarFecha'])->name('cursos.fechas.store');
        Route::delete('cursos/fechas/{fecha}', [CursoController::class, 'quitarFecha'])->name('cursos.fechas.destroy');
        Route::put('inscripciones/{inscripcion}', [AdminInscripcionController::class, 'update'])->name('inscripciones.update');

        Route::post('/ventas/{venta}/aprobar-pago',   [AdminVentaController::class, 'aprobarPago'])->name('ventas.aprobar-pago');
        Route::post('/ventas/{venta}/rechazar-pago',  [AdminVentaController::class, 'rechazarPago'])->name('ventas.rechazar-pago');
        Route::post('/ventas/{venta}/cancelar',       [AdminVentaController::class, 'cancelar'])->name('ventas.cancelar');

        Route::post('/inventario/{inventario}/actualizar', [InventarioController::class, 'actualizar'])->name('inventario.actualizar');

        // Proveedores y compras (entradas de inventario)
        Route::get('/proveedores/crear',              [\App\Http\Controllers\Admin\ProveedorController::class, 'create'])->name('proveedores.create');
        Route::post('/proveedores',                   [\App\Http\Controllers\Admin\ProveedorController::class, 'store'])->name('proveedores.store');
        Route::get('/proveedores/{proveedor}/editar', [\App\Http\Controllers\Admin\ProveedorController::class, 'edit'])->name('proveedores.edit');
        Route::put('/proveedores/{proveedor}',        [\App\Http\Controllers\Admin\ProveedorController::class, 'update'])->name('proveedores.update');
        Route::post('/proveedores/{proveedor}/estado',[\App\Http\Controllers\Admin\ProveedorController::class, 'toggle'])->name('proveedores.toggle');
        Route::get('/compras/registrar',              [\App\Http\Controllers\Admin\CompraController::class, 'create'])->name('compras.create');
        Route::post('/compras',                       [\App\Http\Controllers\Admin\CompraController::class, 'store'])->name('compras.store');
        Route::post('/compras/{compra}/anular',       [\App\Http\Controllers\Admin\CompraController::class, 'anular'])->name('compras.anular');

    });

    // ── Consulta de catálogo, inventario, ventas y reportes (Admin + Asesor + Gerente) ─
    Route::prefix('admin')->name('admin.')->middleware('role:Administrador,Asesor,Gerente')->group(function () {
        Route::get('productos',              [ProductoController::class, 'index'])->name('productos.index');
        Route::get('cursos',                 [CursoController::class, 'index'])->name('cursos.index');
        Route::get('agenda-cursos',          [\App\Http\Controllers\Admin\AgendaCursosController::class, 'index'])->name('agenda-cursos.index');
        Route::get('cursos/{curso}/inscripciones', [AdminInscripcionController::class, 'index'])->name('cursos.inscripciones');
        Route::get('cursos/{curso}/inscripciones/{fecha}', [AdminInscripcionController::class, 'fecha'])->name('cursos.inscripciones.fecha');
        Route::get('/inventario',            [InventarioController::class, 'index'])->name('inventario');
        Route::get('/proveedores',           [\App\Http\Controllers\Admin\ProveedorController::class, 'index'])->name('proveedores.index');
        Route::get('/compras',               [\App\Http\Controllers\Admin\CompraController::class, 'index'])->name('compras.index');
        Route::get('/compras/{compra}',      [\App\Http\Controllers\Admin\CompraController::class, 'show'])->whereNumber('compra')->name('compras.show');
        Route::get('/ventas',                [AdminVentaController::class, 'index'])->name('ventas');
        Route::get('/ventas/{venta}',             [AdminVentaController::class, 'show'])->whereNumber('venta')->name('ventas.show');
        Route::get('/ventas/{venta}/orden-venta', [AdminVentaController::class, 'orden'])->name('ventas.orden');
        Route::get('/reportes',              [\App\Http\Controllers\Admin\ReporteController::class, 'ventas'])->name('reportes');
        Route::get('/reportes/ventas/pdf',   [\App\Http\Controllers\Admin\ReporteController::class, 'ventasPdf'])->name('reportes.ventas.pdf');
        Route::get('/reportes/compras',      [\App\Http\Controllers\Admin\ReporteController::class, 'compras'])->name('reportes.compras');
        Route::get('/reportes/compras/pdf',  [\App\Http\Controllers\Admin\ReporteController::class, 'comprasPdf'])->name('reportes.compras.pdf');
        Route::get('/buscar',                [\App\Http\Controllers\Admin\BuscarController::class, 'index'])->name('buscar');
    });

    // ── Carrito (solo Clientes) ───────────────────────────────────────────────
    Route::prefix('carrito')->name('carrito.')->middleware('role:Cliente')->group(function () {
        Route::get('/',                      [CarritoController::class, 'index'])->name('index');
        Route::post('/sincronizar',          [CarritoController::class, 'sincronizar'])->name('sincronizar');
        Route::post('/cuenta',               [CarritoController::class, 'guardarEnCuenta'])->name('cuenta');
    });

    Route::post('/cursos/{curso}/inscribirse', [InscripcionController::class, 'store'])
        ->middleware('role:Cliente')->name('cursos.inscribirse');

    // ── Compra en la tienda (solo Clientes) ────────────────────────────────────
    Route::middleware('role:Cliente')->group(function () {
        Route::get('/checkout',                        [CheckoutController::class, 'mostrar'])->name('checkout.mostrar');
        Route::post('/checkout',                       [CheckoutController::class, 'procesar'])->name('checkout.procesar');
        Route::get('/checkout/{numero}/pago',          [CheckoutController::class, 'pago'])->name('checkout.pago');
        Route::post('/checkout/{numero}/comprobante',  [CheckoutController::class, 'subirComprobante'])
            ->middleware('throttle:10,1')->name('checkout.comprobante');
        Route::get('/checkout/{numero}/resultado',     [CheckoutController::class, 'resultado'])->name('checkout.resultado');

        // Dashboard cliente
        Route::prefix('mi-cuenta')->name('mi-cuenta.')->group(function () {
            Route::get('/',                    [ClienteDashboardController::class, 'index'])->name('inicio');
            Route::get('/pedidos',             [ClienteDashboardController::class, 'pedidos'])->name('pedidos');
            Route::get('/pedidos/{venta}',     [ClienteDashboardController::class, 'pedido'])->name('pedido');
            Route::get('/cursos',              [ClienteDashboardController::class, 'cursos'])->name('cursos');
            Route::get('/cursos/{inscripcion}/comprobante', [ClienteDashboardController::class, 'comprobanteCurso'])->name('cursos.comprobante');
            Route::get('/perfil',              [ClienteDashboardController::class, 'perfil'])->name('perfil');
            Route::put('/perfil',              [ClienteDashboardController::class, 'actualizarPerfil'])->name('perfil.update');
            Route::post('/pedidos/{venta}/cancelar', [ClienteDashboardController::class, 'cancelarPedido'])->name('pedido.cancelar');
            Route::get('/pedidos/{venta}/orden-venta', [ClienteDashboardController::class, 'ordenVenta'])->name('pedido.orden');
        });
    });

});

