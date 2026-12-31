<?php

namespace Tests\Feature\Admin;

use App\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class UsuarioAdminTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_index_lista_admins()
    {
        $this->makeUsuario(['nombre' => 'Admin Listado']);

        $response = $this->asAdmin()->get('/admin');

        $response->assertStatus(200);
        $response->assertSee('Admin Listado');
    }

    public function test_create_renderiza_formulario()
    {
        $this->asAdmin()->get('/admin/create')->assertStatus(200);
    }

    public function test_store_crea_admin_con_password_hasheada()
    {
        $response = $this->asAdmin()->post('/admin', [
            'nombre' => 'Nuevo Admin',
            'email' => 'nuevo@example.test',
            'telefono' => '1234',
            'pass1' => 'clave1',
            'pass2' => 'clave1',
        ]);

        $response->assertRedirect(url('admin?mensaje=Se creo correctamente el administradort&tipo=seccess'));

        $admin = Usuario::where('email', 'nuevo@example.test')->first();
        $this->assertNotNull($admin);
        $this->assertSame('Nuevo Admin', $admin->nombre);
        $this->assertSame(sha1('clave1'), $admin->pass);
    }

    public function test_store_rechaza_passwords_que_no_coinciden()
    {
        $response = $this->asAdmin()->post('/admin', [
            'nombre' => 'Nuevo Admin',
            'email' => 'nuevo@example.test',
            'telefono' => '1234',
            'pass1' => 'clave1',
            'pass2' => 'clave2',
        ]);

        $response->assertRedirect(url('admin/create?mensaje=Las contraseñas no coisiden&tipo=warning'));
        $this->assertNull(Usuario::where('email', 'nuevo@example.test')->first());
    }

    public function test_show_y_edit_renderizan_el_admin()
    {
        $id = $this->makeUsuario(['nombre' => 'Admin Visible']);

        $response = $this->asAdmin()->get('/admin/'.$id);
        $response->assertStatus(200);
        $response->assertSee('Admin Visible');

        $response = $this->asAdmin()->get('/admin/'.$id.'/edit');
        $response->assertStatus(200);
        $response->assertSee('Admin Visible');
    }

    public function test_update_modifica_admin_y_hashea_password()
    {
        $id = $this->makeUsuario(['nombre' => 'Original']);

        $response = $this->asAdmin()->put('/admin/'.$id, [
            'nombre' => 'Actualizado',
            'email' => 'actualizado@example.test',
            'telefono' => '9999',
            'pass1' => 'nueva',
            'pass2' => 'nueva',
        ]);

        $response->assertRedirect(url('admin?mensaje=Se edito el admin&tipo=success'));

        $admin = Usuario::find($id);
        $this->assertSame('Actualizado', $admin->nombre);
        $this->assertSame('actualizado@example.test', $admin->email);
        $this->assertSame(sha1('nueva'), $admin->pass);
    }

    public function test_update_rechaza_passwords_que_no_coinciden()
    {
        $id = $this->makeUsuario(['nombre' => 'Original']);

        $response = $this->asAdmin()->put('/admin/'.$id, [
            'nombre' => 'Actualizado',
            'email' => 'actualizado@example.test',
            'telefono' => '9999',
            'pass1' => 'nueva',
            'pass2' => 'otra',
        ]);

        $response->assertRedirect(url('admin/'.$id.'/edit?mensaje=contraseñas no coinsiden'));
        $this->assertSame('Original', Usuario::find($id)->nombre);
    }

    public function test_update_admin_inexistente_redirige_sin_crear()
    {
        $response = $this->asAdmin()->put('/admin/999999', [
            'nombre' => 'Fantasma',
            'email' => 'fantasma@example.test',
            'telefono' => '0',
            'pass1' => 'x',
            'pass2' => 'x',
        ]);

        $response->assertRedirect(url('admin?mensaje=no existe el admin'));
        $this->assertNull(Usuario::where('email', 'fantasma@example.test')->first());
    }

    public function test_destroy_elimina_admin_y_redirige()
    {
        $id = $this->makeUsuario();

        $response = $this->asAdmin()->delete('/admin/'.$id);

        $response->assertRedirect(url('admin?mensaje=se elimino con exito&tipo=success'));
        $this->assertNull(Usuario::find($id));
    }
}
