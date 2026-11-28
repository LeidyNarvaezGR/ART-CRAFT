<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CuentaClienteWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.artcraft_api.url' => 'http://127.0.0.1:8001/api']);
        Http::fake(['http://127.0.0.1:8001/api/catalogo' => Http::response([])]);
    }

    private function datosRegistro(array $cambios = []): array
    {
        return array_replace([
            'nombre' => 'Cliente de prueba',
            'email' => '  CLIENTE@example.test ',
            'password' => 'Una-clave-42',
            'password_confirmation' => 'Una-clave-42',
        ], $cambios);
    }

    private function cliente(array $cambios = []): User
    {
        return User::factory()->create($cambios + ['rol' => 'cliente']);
    }

    private function entrar(User $usuario): void
    {
        $this->post(route('cliente.login'), [
            'usuario' => strtoupper($usuario->email),
            'password' => 'password',
        ])->assertRedirect(route('mi-perfil'));
    }

    public function test_la_foto_del_perfil_solo_pertenece_a_la_cuenta_activa(): void
    {
        Storage::fake('local');
        $rutaFoto = route('mi-perfil.foto');
        $subir = route('mi-perfil.foto.actualizar');
        $this->get($rutaFoto)->assertRedirect(route('cliente.acceso'));

        $cliente = $this->cliente();
        $this->entrar($cliente);
        $this->post($subir, ['foto' => UploadedFile::fake()->create('archivo.pdf')])
            ->assertSessionHasErrors('foto');
        $this->get($rutaFoto)->assertNotFound();

        foreach (['favicon.png', 'imagenes/logo-icono.png'] as $imagen) {
            $contenido = file_get_contents(public_path($imagen));
            $this->post($subir, [
                'foto' => UploadedFile::fake()->createWithContent('foto.png', $contenido),
                'usuario_id' => 9999,
            ])->assertRedirect(route('mi-perfil'));
            $respuesta = $this->get($rutaFoto)->assertOk()->assertHeader('Content-Type', 'image/png');
            $this->assertSame($contenido, $respuesta->streamedContent());
        }

        $this->get(route('mi-perfil'))->assertSee('Cambiar foto');
        $this->assertCount(1, Storage::disk('local')->allFiles('clientes/fotos'));
        $this->post(route('cliente.salir'))->assertRedirect();
        $this->entrar($this->cliente());
        $this->get($rutaFoto)->assertNotFound();
        $this->get(route('mi-perfil'))->assertSee('Subir foto')->assertDontSee('Cambiar foto');
    }

    public function test_registro_crea_el_cliente_y_regenera_la_sesion(): void
    {
        $this->withSession(['_token' => str_repeat('a', 40)]);
        $idAnterior = session()->getId();

        $this->postJson(route('cliente.registrar'), $this->datosRegistro())
            ->assertOk()->assertJsonPath('rol', 'cliente')
            ->assertJsonPath('redirect', route('mi-perfil'))
            ->assertJsonStructure(['csrf_token']);

        $cliente = User::sole();
        $this->assertSame('cliente', $cliente->rol);
        $this->assertSame('cliente@example.test', $cliente->email);
        $this->assertTrue(Hash::check('Una-clave-42', $cliente->password));
        $this->assertAuthenticatedAs($cliente, 'cliente');
        $this->assertGuest('web');
        $this->assertNotSame($idAnterior, session()->getId());
        $this->assertNotSame(str_repeat('a', 40), session()->token());
        $this->get(route('mi-perfil'))->assertOk()->assertSee($cliente->name);
    }

    public function test_valida_registro_y_bloquea_roles_ajenos_o_correos_duplicados(): void
    {
        $this->postJson(route('cliente.registrar'), $this->datosRegistro([
            'nombre' => '123', 'email' => 'incorrecto', 'password_confirmation' => 'distinta',
            'tipo' => 'artesano', 'rol' => 'admin',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'email', 'password', 'tipo', 'rol']);
        $this->assertDatabaseCount('users', 0);

        User::factory()->create(['email' => 'cliente@example.test', 'rol' => 'artesano']);
        $this->postJson(route('cliente.registrar'), $this->datosRegistro())
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_rutas_heredadas_aceptan_clientes_reales_y_rechazan_clave_incorrecta(): void
    {
        $this->get(route('acceso'))->assertRedirect(route('cliente.acceso'));
        $this->get(route('registro'))->assertRedirect(route('cliente.registro'));
        $this->post(route('registrar'), $this->datosRegistro())->assertRedirect(route('mi-perfil'));
        $this->post(route('salir'))->assertRedirect(route('cliente.acceso'));

        $this->postJson(route('login'), ['usuario' => 'cliente@example.test', 'password' => 'errada'])
            ->assertUnprocessable()->assertJsonValidationErrors('usuario');
        $this->assertGuest('cliente');
        $this->post(route('login'), ['usuario' => 'CLIENTE@example.test', 'password' => 'Una-clave-42'])
            ->assertRedirect(route('mi-perfil'));
    }

    public function test_protege_perfil_de_invitados_y_sesiones_demo(): void
    {
        $this->get(route('mi-perfil'))->assertRedirect(route('cliente.acceso'));
        $this->patchJson(route('mi-perfil.actualizar'), ['nombre' => 'Otro'])->assertUnauthorized();
        $this->withSession(['usuario' => ['rol' => 'cliente', 'nombre' => 'Demo']])
            ->get(route('mi-perfil'))->assertRedirect(route('cliente.acceso'));
    }

    public function test_cerrar_sesion_separa_el_carrito_y_conserva_la_guardia_admin(): void
    {
        $admin = User::factory()->create(['rol' => 'admin']);
        $this->post(route('admin.ingresar'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->entrar($this->cliente());
        $this->withSession(['carrito' => [4 => 1], 'orden_reciente' => ['orden_id' => 22]]);
        $anterior = session()->getId();

        $this->post(route('cliente.salir'))->assertRedirect(route('cliente.acceso'))
            ->assertSessionMissing('orden_reciente')->assertSessionMissing('usuario')
            ->assertSessionMissing('carrito');

        $this->assertNotSame($anterior, session()->getId());
        $this->assertGuest('cliente');
        $this->assertAuthenticatedAs($admin, 'web');
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('mi-perfil'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_administrador_mantiene_sus_rutas_y_credenciales(): void
    {
        $admin = User::factory()->create(['rol' => 'admin']);

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))->assertOk();
        $this->from(route('admin.login'))->post(route('admin.ingresar'), [
            'email' => $admin->email, 'password' => 'incorrecta',
        ])->assertRedirect(route('admin.login'))->assertSessionHasErrors('email');
        $this->assertGuest('web');

        $this->post(route('admin.ingresar'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.perfil'))->assertOk();
        $this->patchJson(route('mi-perfil.actualizar'))->assertForbidden();
        $this->post(route('admin.salir'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest('web');
    }

    public function test_mantiene_el_acceso_del_artesano_y_su_sesion_al_salir_el_cliente(): void
    {
        $this->get(route('acceso', ['tipo' => 'artesano']))->assertOk();
        $this->get(route('registro', ['tipo' => 'artesano']))->assertOk();
        $artesano = User::factory()->create(['name' => 'Artesano local', 'rol' => 'artesano']);
        $this->postJson(route('login'), ['usuario' => $artesano->email, 'password' => 'incorrecta', 'tipo' => 'artesano'])
            ->assertUnprocessable()->assertJsonValidationErrors('usuario');
        $this->postJson(route('login'), ['usuario' => $artesano->email, 'password' => 'password', 'tipo' => 'artesano'])
            ->assertOk()->assertJsonPath('rol', 'artesano')->assertJsonStructure(['csrf_token', 'redirect']);
        $this->assertAuthenticatedAs($artesano, 'artesano');
        $this->assertGuest('web');
        $this->get(route('mi-perfil'))->assertRedirect(route('perfil-artesano'));
        $this->putJson(route('mi-perfil.clave'))->assertForbidden();

        $this->entrar($this->cliente());
        $this->post(route('cliente.salir'))->assertRedirect(route('cliente.acceso'))
            ->assertSessionHas('usuario.nombre', 'Artesano local');
        $this->get(route('perfil-artesano'))->assertOk()->assertSee('Artesano local');

        $this->from(route('perfil-artesano'))->post(route('salir'))->assertRedirect(route('inicio'));
        $this->assertNull(session('usuario'));
        $this->assertGuest('artesano');
        $this->postJson(route('registrar'), $this->datosRegistro(['tipo' => 'artesano']))
            ->assertCreated()->assertJsonPath('rol', 'artesano');
        $nuevo = User::where('email', 'cliente@example.test')->sole();
        $this->assertAuthenticatedAs($nuevo, 'artesano');
        $this->assertTrue(Hash::check('Una-clave-42', $nuevo->password));
        $this->assertSame('artesano', $nuevo->rol);
    }

    public function test_guardia_cliente_rechaza_credenciales_de_admin_y_artesano(): void
    {
        foreach (['admin', 'artesano'] as $rol) {
            $usuario = User::factory()->create(['rol' => $rol]);
            $this->postJson(route('cliente.login'), ['usuario' => $usuario->email, 'password' => 'password'])
                ->assertUnprocessable()->assertJsonValidationErrors('usuario');
            $this->assertGuest('cliente');
        }
    }

    public function test_bloquear_una_cuenta_impide_ingresar_y_revoca_acceso_privado(): void
    {
        $cliente = $this->cliente();
        $artesano = User::factory()->create(['rol' => 'artesano']);
        $this->entrar($cliente);
        $cliente->update(['bloqueado' => true]);
        Auth::forgetGuards();
        $this->get(route('mi-perfil'))->assertRedirect(route('cliente.acceso'));
        $this->postJson(route('cliente.login'), ['usuario' => $cliente->email, 'password' => 'password'])
            ->assertUnprocessable();

        $this->post(route('login'), ['usuario' => $artesano->email, 'password' => 'password', 'tipo' => 'artesano'])
            ->assertRedirect(route('perfil-artesano'));
        $artesano->update(['bloqueado' => true]);
        Auth::forgetGuards();
        $this->postJson(route('guardar-producto'))->assertUnauthorized();
        $this->postJson(route('login'), ['usuario' => $artesano->email, 'password' => 'password', 'tipo' => 'artesano'])
            ->assertUnprocessable();
    }

    public function test_cerrar_el_panel_conserva_las_guardias_de_la_tienda(): void
    {
        $admin = User::factory()->create(['rol' => 'admin']);
        $artesano = User::factory()->create(['rol' => 'artesano']);
        $cliente = $this->cliente();
        $this->post(route('admin.ingresar'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->post(route('login'), ['usuario' => $artesano->email, 'password' => 'password', 'tipo' => 'artesano'])
            ->assertRedirect(route('perfil-artesano'));
        $this->entrar($cliente);
        $this->post(route('admin.salir'))->assertRedirect(route('admin.login'));
        $this->assertGuest('web');
        $this->assertAuthenticatedAs($cliente, 'cliente');
        $this->assertAuthenticatedAs($artesano, 'artesano');
        $this->get(route('mi-perfil'))->assertOk();
    }

    public function test_perfil_solo_actualiza_la_cuenta_autenticada_y_valida_el_correo(): void
    {
        $cliente = $this->cliente();
        $otro = $this->cliente(['name' => 'Perfil ajeno']);
        $this->entrar($cliente);

        $this->get(route('mi-perfil'))->assertOk()->assertSee($cliente->email)
            ->assertDontSee($otro->name)->assertDontSee($otro->email)
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->patchJson(route('mi-perfil.actualizar'), ['nombre' => 'Nuevo nombre', 'email' => $otro->email])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->patchJson(route('mi-perfil.actualizar'), ['nombre' => 'Nuevo nombre', 'email' => 'nuevo@example.test'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->patch(route('mi-perfil.actualizar'), [
            'id' => $otro->id, 'rol' => 'admin', 'nombre' => 'Nuevo nombre', 'email' => 'NUEVO@example.test',
            'current_password' => 'password',
        ])->assertRedirect(route('mi-perfil'));

        $this->assertDatabaseHas('users', ['id' => $cliente->id, 'name' => 'Nuevo nombre', 'email' => 'nuevo@example.test', 'rol' => 'cliente']);
        $this->assertSame('Perfil ajeno', $otro->fresh()->name);
    }

    public function test_clave_actual_confirmacion_y_revocacion_de_una_sesion_anterior(): void
    {
        $cliente = $this->cliente();
        $this->entrar($cliente);
        $firmaVieja = session('cliente_clave');

        $this->putJson(route('mi-perfil.clave'), ['current_password' => 'incorrecta', 'password' => 'Clave-nueva-71'])
            ->assertUnprocessable()->assertJsonValidationErrors(['current_password', 'password']);
        $this->put(route('mi-perfil.clave'), [
            'current_password' => 'password',
            'password' => 'Clave-nueva-71',
            'password_confirmation' => 'Clave-nueva-71',
        ])->assertRedirect(route('mi-perfil'));

        $this->assertTrue(Hash::check('Clave-nueva-71', $cliente->fresh()->password));
        $this->get(route('mi-perfil'))->assertOk();
        Auth::forgetGuards();
        $this->withSession(['cliente_clave' => $firmaVieja])
            ->get(route('mi-perfil'))->assertRedirect(route('cliente.acceso'));

        $this->postJson(route('cliente.login'), ['usuario' => $cliente->email, 'password' => 'password'])
            ->assertUnprocessable();
        $this->post(route('cliente.login'), ['usuario' => $cliente->email, 'password' => 'Clave-nueva-71'])
            ->assertRedirect(route('mi-perfil'));
    }

    public function test_las_paginas_publicas_reflejan_una_sesion_revocada(): void
    {
        config(['services.artcraft_api.url' => 'http://127.0.0.1:8001/api']);
        $cliente = $this->cliente();
        $this->entrar($cliente);
        $this->get(route('categorias'))->assertOk()->assertSee('data-autenticado="1"', false);

        $cliente->update(['password' => 'Clave-renovada-92']);
        Auth::forgetGuards();

        $this->get(route('inicio'))->assertOk()
            ->assertViewHas('urls', fn (array $urls) => $urls['autenticado'] === false)
            ->assertSessionMissing('usuario')
            ->assertSessionMissing('cliente_clave');
        $this->get(route('categorias'))->assertOk()->assertSee('data-autenticado="0"', false);
    }

    public function test_limita_intentos_de_acceso_con_la_misma_identidad(): void
    {
        $datos = ['usuario' => 'intentos@example.test', 'password' => 'incorrecta'];

        foreach (range(1, 5) as $intento) {
            $this->postJson(route('cliente.login'), $datos)->assertUnprocessable();
        }

        $this->postJson(route('cliente.login'), $datos)->assertTooManyRequests();
    }
}
