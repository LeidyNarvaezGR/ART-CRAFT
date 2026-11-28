<?php

namespace Tests\Feature;

use App\Http\Controllers\ArtesanoController;
use Tests\TestCase;

class SubidaProductoWebTest extends TestCase
{
    public function test_invitado_no_puede_abrir_el_formulario_ni_enviar_un_producto(): void
    {
        $acceso = route('acceso', ['tipo' => 'artesano']);

        $this->get(route('subir-producto'))->assertRedirect($acceso);
        $this->post(route('guardar-producto'))->assertRedirect($acceso);
        $this->postJson(route('guardar-producto'))->assertUnauthorized();
    }

    public function test_cliente_no_puede_abrir_el_formulario_ni_enviar_un_producto(): void
    {
        $this->withSession(['usuario' => ['rol' => 'cliente']]);

        $this->get(route('subir-producto'))->assertForbidden();
        $this->post(route('guardar-producto'))->assertForbidden();
    }

    public function test_sesion_de_artesano_conserva_el_acceso_a_ambas_rutas(): void
    {
        $this->partialMock(ArtesanoController::class, function ($controlador) {
            $controlador->shouldReceive('subirProducto')->once()->andReturn(view('cliente.mensajes'));
            $controlador->shouldReceive('guardarProducto')->once()->andReturn(redirect()->route('subir-producto'));
        });

        $this->withSession(['usuario' => ['rol' => 'artesano']]);

        $this->get(route('subir-producto'))->assertOk();
        $this->post(route('guardar-producto'))->assertRedirect(route('subir-producto'));
    }
}
