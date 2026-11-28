<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\RestablecerClaveCliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class RecuperarClaveClienteTest extends TestCase
{
    use RefreshDatabase;

    public function test_cliente_solicita_un_enlace_y_lo_usa_una_vez(): void
    {
        Notification::fake();
        config(['app.url' => 'https://web.example.test']);
        $cliente = User::factory()->create(['rol' => 'cliente']);
        $this->get(route('cliente.acceso'))->assertOk()->assertSee('Olvidé mi contraseña');
        $this->post(route('cliente.clave.enviar'), ['email' => strtoupper($cliente->email)])
            ->assertRedirect(route('cliente.clave.solicitud'));

        $notificacion = Notification::sent($cliente, RestablecerClaveCliente::class)->sole();
        $ruta = route('cliente.clave.restablecer', ['token' => $notificacion->token, 'email' => $cliente->email], false);
        $this->assertSame('https://web.example.test'.$ruta, $notificacion->toMail($cliente)->actionUrl);
        $this->get($ruta)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');

        $guardar = route('cliente.clave.guardar', $notificacion->token);
        $datos = ['email' => $cliente->email, 'password' => 'Clave-nueva-72', 'password_confirmation' => 'Clave-nueva-72'];
        $this->postJson($guardar, array_replace($datos, ['password_confirmation' => 'distinta']))
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->post($guardar, $datos)->assertRedirect(route('cliente.acceso'));
        $this->assertTrue(Hash::check('Clave-nueva-72', $cliente->fresh()->password));
        $this->assertFalse(Hash::check('password', $cliente->fresh()->password));
        $this->post($guardar, $datos)->assertRedirect(route('cliente.clave.solicitud'))->assertSessionHasErrors('email');
    }

    public function test_no_revela_cuentas_ni_permite_recuperar_otro_rol(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['rol' => 'admin']);
        $inexistente = $this->post(route('cliente.clave.enviar'), ['email' => 'inexistente@example.test']);
        $mensaje = session('mensaje');
        $inexistente->assertRedirect(route('cliente.clave.solicitud'));
        $this->post(route('cliente.clave.enviar'), ['email' => $admin->email])->assertSessionHas('mensaje', $mensaje);
        Notification::assertNothingSent();

        $token = Password::broker('users')->createToken($admin);
        $this->post(route('cliente.clave.guardar', $token), [
            'email' => $admin->email, 'password' => 'Clave-nueva-72', 'password_confirmation' => 'Clave-nueva-72',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_enlace_vencido_se_rechaza(): void
    {
        $cliente = User::factory()->create(['rol' => 'cliente']);
        $token = Password::broker('users')->createToken($cliente);
        $this->travel(config('auth.passwords.users.expire') + 1)->minutes();

        $this->post(route('cliente.clave.guardar', $token), [
            'email' => $cliente->email, 'password' => 'Clave-nueva-72', 'password_confirmation' => 'Clave-nueva-72',
        ])->assertRedirect(route('cliente.clave.solicitud'))->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $cliente->fresh()->password));
    }
}
