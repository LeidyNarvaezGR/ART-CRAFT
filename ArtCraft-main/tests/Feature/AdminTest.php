<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\SimulaCatalogoLocal;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase, SimulaCatalogoLocal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->simularCatalogoLocal();
    }

    private function admin(): User
    {
        return User::factory()->create([
            'email' => 'admin@artcraft.com',
            'password' => Hash::make('admin12345'),
            'rol' => 'admin',
        ]);
    }

    public function test_invitado_es_redirigido_al_login_del_admin(): void
    {
        $this->get('/admin/productos')->assertRedirect(route('admin.login'));
    }

    public function test_login_muestra_el_formulario(): void
    {
        $this->get(route('admin.login'))->assertOk()->assertViewIs('admin.login');
    }

    public function test_ingreso_con_credenciales_validas_lleva_al_panel(): void
    {
        $this->admin();

        $this->post(route('admin.ingresar'), [
            'email' => 'admin@artcraft.com',
            'password' => 'admin12345',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin/productos')->assertOk()->assertSee('Productos');
    }

    public function test_ingreso_con_clave_incorrecta_falla(): void
    {
        $this->admin();

        $this->post(route('admin.ingresar'), [
            'email' => 'admin@artcraft.com',
            'password' => 'clave-mala',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_usuario_sin_rol_admin_no_puede_borrar(): void
    {
        $this->admin();
        $artesano = User::factory()->create(['rol' => 'artesano']);
        $producto = Producto::factory()->create();

        $this->actingAs($artesano)
            ->delete('/admin/productos/'.$producto->id)
            ->assertRedirect(route('admin.login'));

        $this->assertDatabaseHas('productos', ['id' => $producto->id]);
    }

    public function test_admin_solicita_borrar_un_producto_en_el_backend(): void
    {
        $this->actingAs($this->admin());
        $producto = Producto::factory()->create();

        config(['services.admin_api.token' => 'solo-qa']);
        $url = 'http://127.0.0.1:8001/api/admin/productos/'.$producto->id;
        Http::fake([$url => Http::response(null, 204)]);

        $this->delete('/admin/productos/'.$producto->id)
            ->assertSessionHas('mensaje', 'Producto eliminado correctamente.');

        Http::assertSent(fn ($request) => $request->method() === 'DELETE' && $request->url() === $url
            && $request->hasHeader('Authorization', 'Bearer solo-qa'));
        $this->assertDatabaseHas('productos', ['id' => $producto->id]);
    }

    public function test_cerrar_sesion_del_admin(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/salir')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }
    public function test_las_rutas_del_panel_exigen_un_administrador(): void
    {
        $rutas = [
            ['GET', 'admin.usuarios'], ['PATCH', 'admin.usuarios.bloquear', 1],
            ['PATCH', 'admin.usuarios.desbloquear', 1], ['GET', 'admin.pedidos'],
            ['GET', 'admin.perfil'], ['PUT', 'admin.perfil.actualizar'], ['PUT', 'admin.password'],
            ['GET', 'admin.reportes'], ['GET', 'admin.reportes.exportar'],
        ];

        foreach ($rutas as [$metodo, $ruta]) {
            $parametros = str_starts_with($ruta, 'admin.usuarios.') ? [1] : [];
            $this->call($metodo, route($ruta, $parametros))->assertRedirect(route('admin.login'));
        }

        $cliente = User::factory()->create(['rol' => 'cliente']);
        $this->post(route('cliente.login'), ['usuario' => $cliente->email, 'password' => 'password'])->assertRedirect();
        $this->get(route('admin.usuarios'))->assertRedirect(route('admin.login'));
        $this->patch(route('admin.usuarios.bloquear', $cliente))->assertRedirect(route('admin.login'));
        $this->assertFalse((bool) $cliente->fresh()->bloqueado);
    }

    public function test_el_admin_conserva_el_panel_y_puede_bloquear_y_desbloquear(): void
    {
        config(['services.admin_api.token' => 'solo-qa']);
        Http::fake(['http://127.0.0.1:8001/api/admin/pedidos' => Http::response([])]);
        $this->actingAs($this->admin(), 'web');
        $cliente = User::factory()->create(['rol' => 'cliente']);

        foreach (['dashboard', 'productos', 'usuarios', 'pedidos', 'perfil', 'reportes', 'reportes.exportar'] as $vista) {
            $this->get(route('admin.'.$vista))->assertOk();
        }

        $this->patch(route('admin.usuarios.bloquear', $cliente))->assertRedirect();
        $this->assertTrue($cliente->fresh()->bloqueado);
        $this->patch(route('admin.usuarios.desbloquear', $cliente))->assertRedirect();
        $this->assertFalse($cliente->fresh()->bloqueado);
    }
}
