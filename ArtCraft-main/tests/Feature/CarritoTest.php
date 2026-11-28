<?php

namespace Tests\Feature;

use App\Models\Orden;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Tests\SimulaCatalogoLocal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarritoTest extends TestCase
{
    use RefreshDatabase, SimulaCatalogoLocal;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->simularCatalogoLocal();

        $this->producto = Producto::where('categoria', 'Mochilas')->firstOrFail();
    }

    public function test_agregar_un_producto_lo_guarda_en_la_sesion(): void
    {
        $response = $this->post(route('carrito.agregar'), [
            'producto_id' => $this->producto->id,
            'cantidad' => 2,
        ]);

        $response->assertRedirect();
        $this->assertSame([$this->producto->id => 2], session('carrito'));
    }

    public function test_el_carrito_calcula_el_total_con_envio(): void
    {
        $this->post(route('carrito.agregar'), [
            'producto_id' => $this->producto->id,
            'cantidad' => 2,
        ]);

        $total = $this->producto->precio * 2 + 10000;

        $this->get(route('carrito'))
            ->assertOk()
            ->assertSee($this->producto->nombre)
            ->assertSee(number_format($total, 0, ',', '.'), false);
    }

    public function test_se_puede_cambiar_la_cantidad(): void
    {
        $this->post(route('carrito.agregar'), ['producto_id' => $this->producto->id, 'cantidad' => 1]);

        $this->post(route('carrito.actualizar'), ['producto_id' => $this->producto->id, 'cantidad' => 4]);

        $this->assertSame([$this->producto->id => 4], session('carrito'));
    }

    public function test_quitar_y_vaciar_dejan_el_carrito_sin_productos(): void
    {
        $otro = Producto::where('id', '!=', $this->producto->id)->firstOrFail();

        $this->post(route('carrito.agregar'), ['producto_id' => $this->producto->id, 'cantidad' => 2]);
        $this->post(route('carrito.agregar'), ['producto_id' => $otro->id, 'cantidad' => 1]);

        $this->post(route('carrito.quitar'), ['producto_id' => $this->producto->id]);
        $this->assertSame([$otro->id => 1], session('carrito'));

        $this->post(route('carrito.vaciar'));
        $this->assertEmpty(session('carrito'));
    }

    public function test_comprar_ahora_manda_a_pagar_con_el_producto_agregado(): void
    {
        $response = $this->post(route('carrito.agregar'), [
            'producto_id' => $this->producto->id,
            'cantidad' => 1,
            'ir_a' => 'pagar',
        ]);

        $response->assertRedirect(route('pagar'));
        $this->assertSame([$this->producto->id => 1], session('carrito'));
    }

    public function test_la_pagina_de_pago_muestra_el_mismo_total(): void
    {
        $this->post(route('carrito.agregar'), ['producto_id' => $this->producto->id, 'cantidad' => 3]);

        $this->entrar(User::factory()->create(['rol' => 'cliente']));
        $total = $this->producto->precio * 3 + 10000;

        $this->get(route('pagar'))
            ->assertOk()
            ->assertViewHas('total', $total);
    }

    public function test_la_portada_entrega_el_carrito_que_ya_tenia_la_sesion(): void
    {
        $this->withSession(['carrito' => [$this->producto->id => 2]]);

        $this->get(route('inicio'))
            ->assertOk()
            ->assertSee('data-carrito-ids="['.$this->producto->id.']"', false);
    }

    public function test_incrementa_sin_duplicar_y_valida_limites(): void
    {
        $datos = ['producto_id' => $this->producto->id];

        $this->postJson(route('carrito.agregar'), $datos + ['cantidad' => 2])
            ->assertOk()->assertJsonPath('total_carrito', 2);
        $this->postJson(route('carrito.agregar'), $datos)
            ->assertOk()->assertJsonPath('total_carrito', 3);
        $this->post(route('carrito.actualizar'), $datos + ['cantidad' => 2])->assertRedirect();

        foreach ([0, -1, 100, '1.5', 'abc'] as $cantidad) {
            $this->postJson(route('carrito.actualizar'), $datos + ['cantidad' => $cantidad])
                ->assertUnprocessable()->assertJsonValidationErrors('cantidad');
        }

        $this->postJson(route('carrito.agregar'), $datos + ['cantidad' => 98])->assertUnprocessable();
        $this->get(route('carrito'))->assertViewHas('unidades', 2);
        $this->get(route('carrito'))->assertViewHas('filas', fn ($filas) => count($filas) === 1);
    }

    public function test_ignora_precios_del_navegador_y_aisla_cada_cuenta(): void
    {
        $primero = User::factory()->create(['rol' => 'cliente']);
        $segundo = User::factory()->create(['rol' => 'cliente']);

        $this->post(route('carrito.agregar'), ['producto_id' => $this->producto->id, 'precio' => 1, 'total' => 1]);
        $this->entrar($primero);
        $this->get(route('carrito'))->assertViewHas('total', $this->producto->precio + 10000);

        $this->post(route('cliente.salir'))->assertRedirect();
        $this->get(route('carrito'))->assertViewHas('unidades', 0);
        $this->entrar($segundo);
        $this->get(route('carrito'))->assertViewHas('unidades', 0);
        $this->get(route('pagar'))->assertRedirect(route('carrito'));

        $this->post(route('cliente.salir'))->assertRedirect();
        $this->entrar($primero);
        $this->get(route('carrito'))->assertViewHas('unidades', 1);
    }

    public function test_distingue_de_baja_y_permite_quitar_un_producto(): void
    {
        $this->withSession(['carrito' => [$this->producto->id => 1, 999999 => 2]]);
        $this->entrar(User::factory()->create(['rol' => 'cliente']));
        $this->get(route('carrito'))->assertSee('ya no está disponible')->assertDontSee('Continuar compra');
        $this->get(route('pagar'))->assertRedirect(route('carrito'));

        $this->post(route('carrito.quitar'), ['producto_id' => 999999])->assertRedirect();
        $this->get(route('carrito'))->assertSee('Continuar compra');
    }

    public function test_fallo_del_catalogo_conserva_el_carrito(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::preventStrayRequests();
        Http::fake(['http://127.0.0.1:8001/api/catalogo' => Http::failedConnection()]);

        $this->withSession(['carrito' => [$this->producto->id => 2]]);
        $this->get(route('carrito'))->assertViewHas('catalogoDisponible', false)
            ->assertDontSee('Tu carrito está vacío');
        $this->postJson(route('carrito.agregar'), ['producto_id' => $this->producto->id])
            ->assertUnprocessable()->assertJsonPath('ok', false);
        $this->assertSame([$this->producto->id => 2], session('carrito'));
    }

    public function test_checkout_envia_solo_ids_y_cantidades_validados(): void
    {
        $this->withSession(['carrito' => [$this->producto->id => 2]]);
        $cliente = User::factory()->create(['rol' => 'cliente']);
        $this->entrar($cliente);
        $this->get(route('pagar'))->assertOk()->assertViewHas('total', $this->producto->precio * 2 + 10000)
            ->assertSee('value="'.e($cliente->name).'"', false)
            ->assertSee('value="'.e($cliente->email).'"', false);
        $this->app->instance('env', 'local');
        config(['services.artcraft_demo.key' => 'solo-pruebas']);
        Http::fake([
            'http://127.0.0.1:8001/api/pago/crear' => Http::response([
                'success' => true, 'orden_id' => 12, 'referencia' => 'prueba', 'total' => $this->producto->precio * 2 + 10000,
            ]),
            'http://127.0.0.1:8001/api/pago/confirmar-simulado' => Http::sequence()
                ->push(['estado_pago' => 'pendiente'])
                ->push(['estado_pago' => 'aprobado']),
        ]);

        $datos = [
            'nombre' => 'Cliente de prueba', 'email' => 'cliente@example.test',
            'telefono' => '1234567', 'direccion' => 'Calle de prueba', 'ciudad' => 'Popayan',
            'metodo_pago' => 'pse', 'total' => 1, 'productos' => [['id' => 999, 'cantidad' => 100]],
        ];

        $this->withHeader('X-CSRF-TOKEN', session()->token())->postJson(route('pago.crear'), $datos)
            ->assertStatus(502)->assertSessionHas('carrito', [$this->producto->id => 2]);
        $this->assertDatabaseCount('ordenes', 0);

        $this->withHeader('X-CSRF-TOKEN', session()->token())->postJson(route('pago.crear'), $datos)
            ->assertOk()->assertSessionHas('carrito', [])->assertSessionMissing('resumen_checkout');
        $this->get(route('carrito'))->assertOk()->assertViewHas('unidades', 0);
        $this->get(route('mis.ordenes'))->assertOk()->assertSee('Pago simulado aprobado');
        $this->assertDatabaseHas('ordenes', [
            'usuario_id' => $cliente->id,
            'referencia' => 'prueba',
            'estado' => 'aprobado',
        ]);
        $orden = Orden::query()->where('referencia', 'prueba')->sole();
        $this->assertDatabaseHas('orden_items', [
            'orden_id' => $orden->id, 'nombre' => $this->producto->nombre,
            'cantidad' => 2, 'precio' => $this->producto->precio,
            'subtotal' => $this->producto->precio * 2,
        ]);
        $this->producto->update(['precio' => 100, 'nombre' => 'Producto renombrado']);
        $this->get(route('mis.ordenes.detalle', $orden))->assertOk()
            ->assertSee($orden->items->sole()->nombre)->assertDontSee('Producto renombrado');

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/pago/crear')
            && $request['productos'] === [['id' => $this->producto->id, 'cantidad' => 2]]
            && ! isset($request['total']));
    }

    public function test_mis_pedidos_solo_muestra_la_compra_de_la_cuenta(): void
    {
        $this->get(route('mis.ordenes'))->assertRedirect(route('cliente.acceso'));
        $titular = User::factory()->create(['rol' => 'cliente']);
        $otro = User::factory()->create(['rol' => 'cliente']);
        $orden = Orden::create([
            'usuario_id' => $titular->id, 'nombre_cliente' => $titular->name, 'email' => $otro->email,
            'telefono' => '1234567', 'direccion' => 'Calle de prueba', 'ciudad' => 'Popayan',
            'referencia' => 'ART-PRIVADA-123', 'subtotal' => 25000, 'envio' => 10000,
            'total' => 35000, 'estado' => 'aprobado', 'metodo_pago' => 'pse',
        ]);
        $this->entrar($titular);
        $this->get(route('mis.ordenes'))->assertOk()->assertSee('ART-PRIVADA-123');
        $this->get(route('mis.ordenes.detalle', $orden))->assertOk()->assertSee('El desglose de esta compra anterior');
        $this->post(route('cliente.salir'))->assertRedirect();
        $this->entrar($otro);
        $this->get(route('mis.ordenes'))->assertOk()->assertDontSee('ART-PRIVADA-123');
        $this->get(route('mis.ordenes.detalle', $orden))->assertNotFound();
    }

    public function test_mis_pedidos_muestra_una_compra_anterior_conservada_en_sesion(): void
    {
        $this->entrar(User::factory()->create(['rol' => 'cliente']));
        $this->withSession(['orden_reciente' => [
            'orden_id' => 7, 'referencia' => 'ART-SESION-7', 'estado_pago' => 'aprobado', 'total' => 35000,
        ]]);

        $this->get(route('mis.ordenes'))->assertOk()->assertSee('ART-SESION-7')->assertSee('Ver confirmación');
        $this->get(route('pago.respuesta', 7))->assertOk();
        $this->post(route('cliente.salir'))->assertRedirect();
        $this->get(route('pago.respuesta', 7))->assertForbidden();
    }

    public function test_checkout_no_crea_una_orden_si_falta_la_clave_de_demostracion(): void
    {
        $carrito = [$this->producto->id => 1];
        $this->withSession(['carrito' => $carrito]);
        $this->entrar(User::factory()->create(['rol' => 'cliente']));
        $this->get(route('pagar'))->assertOk();
        $this->app->instance('env', 'local');
        config(['services.artcraft_demo.key' => ' ']);

        $this->withHeader('X-CSRF-TOKEN', session()->token())->postJson(route('pago.crear'), [
            'nombre' => 'Cliente de prueba', 'email' => 'cliente@example.test',
            'telefono' => '1234567', 'direccion' => 'Calle de prueba', 'ciudad' => 'Popayan',
            'metodo_pago' => 'pse',
        ])->assertStatus(500)->assertJsonPath('ok', false)
            ->assertSessionMissing('intento_compra')->assertSessionHas('carrito', $carrito);

        Http::assertNotSent(fn ($request) => $request->method() === 'POST');
        $this->assertDatabaseCount('ordenes', 0);
    }

    public function test_checkout_pide_revisar_si_cambia_el_carrito(): void
    {
        $this->withSession(['carrito' => [$this->producto->id => 1]]);
        $this->entrar(User::factory()->create(['rol' => 'cliente']));
        $this->get(route('pagar'))->assertOk();
        $this->post(route('carrito.actualizar'), ['producto_id' => $this->producto->id, 'cantidad' => 2])
            ->assertRedirect();
        $this->app->instance('env', 'local');

        $this->withHeader('X-CSRF-TOKEN', session()->token())->postJson(route('pago.crear'), [
            'nombre' => 'Cliente de prueba', 'email' => 'cliente@example.test',
            'telefono' => '1234567', 'direccion' => 'Calle de prueba', 'ciudad' => 'Popayan',
            'metodo_pago' => 'pse',
        ])->assertUnprocessable()->assertJsonPath('ok', false);

        Http::assertNotSent(fn ($request) => $request->method() === 'POST');
    }

    private function entrar(User $cliente): void
    {
        $this->post(route('cliente.login'), ['usuario' => $cliente->email, 'password' => 'password'])
            ->assertRedirect(route('mi-perfil'));
    }
}
