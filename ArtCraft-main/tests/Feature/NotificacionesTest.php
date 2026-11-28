<?php

namespace Tests\Feature;

use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\SimulaCatalogoLocal;
use Tests\TestCase;

class NotificacionesTest extends TestCase
{
    use RefreshDatabase, SimulaCatalogoLocal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->simularCatalogoLocal();
    }

    public function test_la_pagina_de_notificaciones_se_muestra(): void
    {
        $this->get('/notificaciones')
            ->assertOk()
            ->assertSee('Notificaciones')
            ->assertDontSee('Producto agregado al carrito');
    }

    public function test_las_notificaciones_incluyen_un_producto_agregado_al_carrito(): void
    {
        $producto = Producto::factory()->create();
        $this->post(route('carrito.agregar'), ['producto_id' => $producto->id])->assertRedirect();

        $this->get('/notificaciones')
            ->assertOk()
            ->assertSee('Producto agregado al carrito')
            ->assertSee($producto->nombre);
    }

    public function test_el_header_muestra_la_campana_con_pendientes_y_desaparece_al_leer(): void
    {
        $producto = Producto::factory()->create();
        $this->post(route('carrito.agregar'), ['producto_id' => $producto->id])->assertRedirect();
        $this->get('/categorias')->assertOk()->assertSee('contador-notificaciones');

        $this->post('/notificaciones/leer')->assertRedirect();

        $this->get('/categorias')->assertOk()->assertDontSee('contador-notificaciones');
        $this->get('/notificaciones')->assertDontSee('sin leer');
    }
}
