<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ArtesanoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarritoController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\ClienteAuthController;
use App\Http\Controllers\ContenidoController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\NotificacionesController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\RecuperarClaveClienteController;
use App\Http\Controllers\ChatbotController;
use App\Http\Middleware\AutenticarCliente;
use App\Http\Middleware\RestringirSubidaWeb;
use Illuminate\Support\Facades\Route;

// INICIO

Route::get('/', [InicioController::class, 'index'])->name('inicio');
Route::get('/inicio', [InicioController::class, 'index']);
Route::get('/api/catalogo', [InicioController::class, 'catalogo'])->name('api.catalogo');

// CATÁLOGO

Route::get('/categorias', [CatalogoController::class, 'categorias'])->name('categorias');
Route::get('/bisuteria', [CatalogoController::class, 'bisuteria'])->name('bisuteria');
Route::get('/ceramica', [CatalogoController::class, 'ceramica'])->name('ceramica');
Route::get('/mascaras', [CatalogoController::class, 'mascaras'])->name('mascaras');
Route::get('/buscar', [CatalogoController::class, 'busqueda'])->name('busqueda');

// DETALLE DE PRODUCTOS

Route::get('/mostrarproducto/{producto}', [CatalogoController::class, 'mostrarProducto'])->name('mostrar-producto');
Route::get('/mostrarbisuteria/{producto}', [CatalogoController::class, 'mostrarBisuteria'])->name('mostrar-bisuteria');
Route::get('/mostrarceramica/{producto}', [CatalogoController::class, 'mostrarCeramica'])->name('mostrar-ceramica');
Route::get('/mostrarmascaras/{producto}', [CatalogoController::class, 'mostrarMascaras'])->name('mostrar-mascaras');

Route::get('/mostrarproducto', [CatalogoController::class, 'mostrarProductoPorDefecto'])
    ->defaults('categoria', 'Mochilas')
    ->defaults('ruta', 'mostrar-producto');

Route::get('/mostrarbisuteria', [CatalogoController::class, 'mostrarProductoPorDefecto'])
    ->defaults('categoria', 'Bisutería')
    ->defaults('ruta', 'mostrar-bisuteria');

Route::get('/mostrarceramica', [CatalogoController::class, 'mostrarProductoPorDefecto'])
    ->defaults('categoria', 'Cerámica')
    ->defaults('ruta', 'mostrar-ceramica');

Route::get('/mostrarmascaras', [CatalogoController::class, 'mostrarProductoPorDefecto'])
    ->defaults('categoria', 'Máscaras')
    ->defaults('ruta', 'mostrar-mascaras');

// CARRITO

Route::get('/carritoartesano', [CarritoController::class, 'index'])->name('carrito');

Route::post('/carritoartesano/agregar', [CarritoController::class, 'agregar'])
    ->block(15, 15)->name('carrito.agregar');

Route::post('/carritoartesano/actualizar', [CarritoController::class, 'actualizar'])
    ->block(15, 15)->name('carrito.actualizar');

Route::post('/carritoartesano/quitar', [CarritoController::class, 'quitar'])
    ->block(15, 15)->name('carrito.quitar');

Route::post('/carritoartesano/vaciar', [CarritoController::class, 'vaciar'])
    ->block(15, 15)->name('carrito.vaciar');

// PAGOS

Route::get('/pagar', [PagoController::class, 'index'])
    ->name('pagar');

Route::post('/pago/crear', [PagoController::class, 'crear'])
    ->block(45, 15)->name('pago.crear');

Route::get('/pago/respuesta/{orden}', [PagoController::class, 'respuesta'])
    ->name('pago.respuesta');


Route::get('/mis-ordenes', [PagoController::class, 'misOrdenes'])
    ->middleware(AutenticarCliente::class)
    ->name('mis.ordenes');

Route::get('/mis-ordenes/{orden}', [PagoController::class, 'detalleOrden'])
    ->whereNumber('orden')
    ->middleware(AutenticarCliente::class)
    ->name('mis.ordenes.detalle');

// AUTENTICACIÓN

Route::get('/acceso', [AuthController::class, 'acceso'])->name('acceso');

Route::post('/acceso', [AuthController::class, 'login'])
    ->middleware('throttle:15,1')->name('login');

Route::get('/registrousuario', [AuthController::class, 'registro'])->name('registro');

Route::post('/registrousuario', [AuthController::class, 'registrar'])
    ->middleware('throttle:10,1')->name('registrar');

Route::post('/salir', [AuthController::class, 'salir'])->name('salir');

// PERFIL DEL ARTESANO

Route::get('/perfilartesano', [ArtesanoController::class, 'perfil'])
    ->name('perfil-artesano');

Route::post('/perfilartesano', [ArtesanoController::class, 'actualizarPerfil'])
    ->name('perfil-artesano.actualizar');

Route::post('/perfilartesano/actualizar', [ArtesanoController::class, 'actualizarPerfil'])
    ->name('artesano.actualizar');

Route::post('/perfilartesano/foto', [ArtesanoController::class, 'actualizarFoto'])
    ->name('artesano.foto');

// PRODUCTOS DEL ARTESANO

Route::middleware(RestringirSubidaWeb::class)->group(function () {

    Route::get('/subirproducto', [ArtesanoController::class, 'subirProducto'])
        ->name('subir-producto');

    Route::post('/subirproducto', [ArtesanoController::class, 'guardarProducto'])
        ->name('guardar-producto');
});

Route::get('/misproductos', [ArtesanoController::class, 'misProductos'])
    ->name('artesano.productos');

Route::get('/misproductos/{id}/editar', [ArtesanoController::class, 'editarProducto'])
    ->name('artesano.productos.editar');

Route::put('/misproductos/{id}', [ArtesanoController::class, 'actualizarProducto'])
    ->name('artesano.productos.actualizar');

Route::delete('/misproductos/{id}', [ArtesanoController::class, 'eliminarProducto'])
    ->name('artesano.productos.eliminar');

// AUTENTICACIÓN DEL CLIENTE

Route::prefix('cliente')->name('cliente.')->group(function () {

    Route::get('/acceso', [ClienteAuthController::class, 'acceso'])
        ->name('acceso');

    Route::post('/acceso', [ClienteAuthController::class, 'login'])
        ->name('login');

    Route::get('/registro', [ClienteAuthController::class, 'registro'])
        ->name('registro');

    Route::post('/registro', [ClienteAuthController::class, 'registrar'])
        ->name('registrar');

    Route::get('/recuperar-clave', [RecuperarClaveClienteController::class, 'solicitud'])
        ->name('clave.solicitud');

    Route::post('/recuperar-clave', [RecuperarClaveClienteController::class, 'enviar'])
        ->middleware('throttle:5,1')
        ->name('clave.enviar');

    Route::get('/restablecer-clave/{token}', [RecuperarClaveClienteController::class, 'formulario'])
        ->where('token', '[a-f0-9]{64}')
        ->name('clave.restablecer');

    Route::post('/restablecer-clave/{token}', [RecuperarClaveClienteController::class, 'restablecer'])
        ->where('token', '[a-f0-9]{64}')
        ->middleware('throttle:10,1')
        ->name('clave.guardar');

    Route::post('/salir', [ClienteAuthController::class, 'salir'])
        ->middleware(AutenticarCliente::class)
        ->name('salir');
});

// PERFIL DEL CLIENTE

Route::middleware(AutenticarCliente::class)->group(function () {

    Route::get('/miperfil', [PerfilController::class, 'cliente'])
        ->name('mi-perfil');

    Route::get('/miperfil/foto', [PerfilController::class, 'foto'])
        ->name('mi-perfil.foto');

    Route::post('/miperfil/foto', [PerfilController::class, 'actualizarFoto'])
        ->middleware('throttle:10,1')
        ->block(15, 15)
        ->name('mi-perfil.foto.actualizar');

    Route::patch('/miperfil', [PerfilController::class, 'actualizar'])
        ->middleware('throttle:20,1')
        ->name('mi-perfil.actualizar');

    Route::put('/miperfil/contrasena', [PerfilController::class, 'cambiarClave'])
        ->middleware('throttle:10,1')
        ->name('mi-perfil.clave');
});

// CONTENIDO

Route::get('/bloghistoria', [ContenidoController::class, 'blog'])->name('blog');
Route::get('/contacto', [ContenidoController::class, 'contacto'])->name('contacto');
Route::post('/contacto', [ContenidoController::class, 'enviarMensaje'])->name('contacto.enviar');
Route::get('/sobrenosotros', [ContenidoController::class, 'sobreNosotros'])->name('sobre-nosotros');

// NOTIFICACIONES

Route::get('/notificaciones', [NotificacionesController::class, 'index'])
    ->name('notificaciones');

Route::post('/notificaciones/leer', [NotificacionesController::class, 'marcarLeidas'])
    ->name('notificaciones.leer');

// ADMINISTRACIÓN ART CRAFT

Route::get('/admin/login', [AdminController::class, 'login'])
    ->name('admin.login');

Route::post('/admin/login', [AdminController::class, 'ingresar'])
    ->name('admin.ingresar');

Route::middleware('auth.admin')->group(function () {

    Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])
        ->name('admin.dashboard');

    Route::get('/admin/productos', [AdminController::class, 'productos'])
        ->name('admin.productos');

    Route::delete('/admin/productos/{producto}', [AdminController::class, 'eliminar'])
        ->name('admin.eliminar');

    Route::post('/admin/salir', [AdminController::class, 'salir'])
        ->name('admin.salir');

    Route::get('/admin/usuarios', [AdminController::class, 'usuarios'])
        ->name('admin.usuarios');

    Route::patch('/admin/usuarios/{id}/bloquear', [AdminController::class, 'bloquear'])
        ->name('admin.usuarios.bloquear');

    Route::patch('/admin/usuarios/{id}/desbloquear', [AdminController::class, 'desbloquear'])
        ->name('admin.usuarios.desbloquear');

    Route::get('/admin/pedidos', [AdminController::class, 'pedidos'])
        ->name('admin.pedidos');

    Route::get('/admin/perfil', [AdminController::class, 'perfil'])
        ->name('admin.perfil');

    Route::put('/admin/perfil', [AdminController::class, 'actualizarPerfil'])
        ->name('admin.perfil.actualizar');

    Route::put('/admin/password', [AdminController::class, 'cambiarPassword'])
        ->name('admin.password');

    Route::get('/admin/reportes', [AdminController::class, 'reportes'])
        ->name('admin.reportes');

    Route::get('/admin/reportes/exportar', [AdminController::class, 'exportarReportes'])
        ->name('admin.reportes.exportar');
});

// CHATBOT

Route::post('/chatbot/mensaje', [ChatbotController::class, 'mensaje'])
    ->middleware('throttle:20,1')
    ->name('chatbot.mensaje');

// RECUPERACION DE CONTRASEÑA ARTESANO Y ADMINISTRADOR

foreach (['artesano', 'admin'] as $rol) {

    Route::prefix($rol)->name($rol.'.')->group(function () use ($rol) {

        Route::get('/recuperar-clave', [
            RecuperarClaveClienteController::class,
            'solicitud'
        ])
        ->defaults('rol', $rol)
        ->name('clave.solicitud');

        Route::post('/recuperar-clave', [
            RecuperarClaveClienteController::class,
            'enviar'
        ])
        ->defaults('rol', $rol)
        ->middleware('throttle:5,1')
        ->name('clave.enviar');

        Route::get('/restablecer-clave/{token}', [
            RecuperarClaveClienteController::class,
            'formulario'
        ])
        ->defaults('rol', $rol)
        ->name('clave.restablecer');

        Route::post('/restablecer-clave/{token}', [
            RecuperarClaveClienteController::class,
            'restablecer'
        ])
        ->defaults('rol', $rol)
        ->middleware('throttle:5,1')
        ->name('clave.guardar');

    });
}
    