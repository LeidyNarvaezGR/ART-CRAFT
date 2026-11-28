<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EstadosCatalogoWebTest extends TestCase
{
    private const API = 'http://127.0.0.1:8001/api/catalogo';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.artcraft_api.url' => 'http://127.0.0.1:8001/api']);
        Http::preventStrayRequests();
    }

    public function test_la_portada_usa_solo_los_destacados_marcados_y_consulta_el_catalogo_una_vez(): void
    {
        $comun = [
            'nombre' => 'Anillo de madera',
            'categoria' => 'Madera',
            'descripcion' => 'Pieza artesanal',
            'precio' => 25000,
            'imagen' => 'https://res.cloudinary.com/ejemplo/image/upload/anillo.jpg',
        ];

        Http::fake([self::API => Http::response([
            ['id' => 4, 'destacado' => false] + $comun,
            ['id' => 5, 'destacado' => true] + $comun,
            ['id' => 6] + $comun,
        ])]);

        $this->get('/')
            ->assertOk()
            ->assertViewHas('destacados', fn ($productos) => $productos->pluck('id')->all() === [5])
            ->assertViewHas('productos', fn ($productos) => $productos->pluck('id')->all() === [4, 5, 6]);

        Http::assertSentCount(1);
    }

    public function test_una_caida_del_backend_se_distingue_de_un_catalogo_vacio(): void
    {
        Http::fake([self::API => Http::failedConnection()]);

        $this->get('/')->assertOk()->assertViewHas('catalogoDisponible', false);
        $this->get('/categorias')->assertStatus(503)->assertSee('El catálogo no está disponible');
        $this->get('/buscar?q=anillo')->assertStatus(503)->assertDontSee('No encontramos productos');
        $this->get('/mostrarproducto/5')->assertStatus(503)->assertSee('El catálogo no está disponible');
        $this->getJson('/api/catalogo')->assertStatus(503);
    }

    public function test_el_catalogo_vacio_tiene_un_mensaje_y_el_producto_ausente_devuelve_404(): void
    {
        Http::fake([self::API => Http::response([])]);

        $this->get('/')->assertOk()->assertViewHas('catalogoDisponible', true);
        $this->get('/categorias')->assertOk()->assertSee('Todavía no hay productos en el catálogo');
        $this->get('/mostrarproducto/5')->assertNotFound();
    }

    public function test_categoria_dinamica_y_detalle_enlazan_al_frontend_y_conservan_cloudinary(): void
    {
        $imagen = 'https://res.cloudinary.com/ejemplo/image/upload/anillo.jpg';
        Http::fake([self::API => Http::response([
            ['id' => 5, 'nombre' => 'Anillo', 'categoria' => 'Madera', 'precio' => 25000, 'imagen' => $imagen],
        ])]);

        $this->get('/categorias?categoria=Madera')
            ->assertOk()
            ->assertSee(route('mostrar-producto', 5), false)
            ->assertSee($imagen);
        $this->get('/mostrarproducto/5')
            ->assertOk()
            ->assertSee(route('categorias', ['categoria' => 'Madera']), false)
            ->assertSee($imagen);
        $this->get('/mostrarbisuteria/5')->assertNotFound();
        $this->get('/mostrarbisuteria')->assertRedirect(route('bisuteria'));
    }

    public function test_el_enlace_de_mochilas_filtra_el_catalogo(): void
    {
        Http::fake([self::API => Http::response([
            ['id' => 4, 'nombre' => 'Mochila artesanal', 'categoria' => 'Mochilas', 'precio' => 65000],
            ['id' => 5, 'nombre' => 'Anillo', 'categoria' => 'Madera', 'precio' => 25000],
        ])]);

        $mochilas = route('categorias', ['categoria' => 'Mochilas']);

        $this->get(route('categorias'))->assertOk()->assertSee('href="'.$mochilas.'"', false);
        $this->get($mochilas)->assertOk()
            ->assertViewHas('categoriaActual', 'Mochilas')
            ->assertViewHas('productos', fn ($productos) => $productos->pluck('id')->all() === [4]);
        $this->get(route('mostrar-producto', 4))->assertOk()->assertViewHas('urlVolver', $mochilas);
    }

    public function test_rechaza_filtros_que_no_son_texto_sin_consultar_el_backend(): void
    {
        Http::fake();

        $this->getJson('/api/catalogo?categoria[]=Madera')->assertUnprocessable();
        $this->getJson('/buscar?q[]=Anillo')->assertUnprocessable();
        Http::assertNothingSent();
    }
}
