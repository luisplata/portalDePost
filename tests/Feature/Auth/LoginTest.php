<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_login_valido_guarda_sesion_y_redirige_a_admin()
    {
        $userId = $this->makeUsuario([
            'email' => 'admin@example.test',
            'pass' => sha1('secret-pass'),
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@example.test',
            'pass' => 'secret-pass',
        ]);

        $response->assertRedirect('/admin');
        $this->assertNotNull(session('admin'));
        $this->assertSame($userId, (int) session('admin')->id);
    }

    public function test_login_con_password_invalida_redirige_con_mensaje_y_sin_sesion()
    {
        $this->makeUsuario([
            'email' => 'admin@example.test',
            'pass' => sha1('secret-pass'),
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@example.test',
            'pass' => 'otra-cosa',
        ]);

        $response->assertStatus(302);
        $this->assertStringContainsString('/login?mensaje=', $response->headers->get('Location'));
        $this->assertStringContainsString('no v', urldecode($response->headers->get('Location')));
        $this->assertNull(session('admin'));
    }

    public function test_login_con_usuario_inexistente_no_guarda_sesion()
    {
        $response = $this->post('/login', [
            'email' => 'nadie@example.test',
            'pass' => 'secret-pass',
        ]);

        $response->assertStatus(302);
        $this->assertStringContainsString('/login?mensaje=', $response->headers->get('Location'));
        $this->assertNull(session('admin'));
    }

    public function test_get_login_renderiza_la_vista()
    {
        $this->get('/login')->assertStatus(200);
    }

    public function test_logout_limpia_la_sesion_y_redirige_a_login()
    {
        $response = $this->withSession(['admin' => (object) ['id' => 1]])
            ->get('/logout');

        $response->assertRedirect('/login');
        $this->assertNull(session('admin'));
    }
}
