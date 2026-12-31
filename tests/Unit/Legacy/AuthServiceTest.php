<?php

namespace Tests\Unit\Legacy;

use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_autenticar_devuelve_usuario_con_credenciales_validas()
    {
        $id = $this->makeUsuario([
            'email' => 'user@example.test',
            'pass' => sha1('clave'),
        ]);

        $user = (new AuthService())->autenticar('user@example.test', 'clave');

        $this->assertNotNull($user);
        $this->assertSame($id, (int) $user->id);
    }

    public function test_autenticar_devuelve_null_con_password_incorrecta()
    {
        $this->makeUsuario([
            'email' => 'user@example.test',
            'pass' => sha1('clave'),
        ]);

        $this->assertNull((new AuthService())->autenticar('user@example.test', 'mala'));
    }

    public function test_autenticar_devuelve_null_con_usuario_inexistente()
    {
        $this->assertNull((new AuthService())->autenticar('nadie@example.test', 'clave'));
    }
}
