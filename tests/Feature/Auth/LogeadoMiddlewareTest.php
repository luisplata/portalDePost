<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class LogeadoMiddlewareTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_rutas_admin_sin_sesion_redirigen_a_logout()
    {
        $this->get('/admin')->assertRedirect('/logout');
        $this->get('/admin/producto')->assertRedirect('/logout');
        $this->get('/admin/stream')->assertRedirect('/logout');
        $this->get('/admin/categoria')->assertRedirect('/logout');
        $this->get('/admin/graficas')->assertRedirect('/logout');
        $this->get('/admin/publicidad')->assertRedirect('/logout');
        $this->get('/admin/placements')->assertRedirect('/logout');
        $this->get('/admin/analitica')->assertRedirect('/logout');
        $this->get('/admin/canales')->assertRedirect('/logout');
        $this->get('/admin/publicaciones')->assertRedirect('/logout');
    }

    public function test_rutas_admin_con_sesion_pasan_el_middleware()
    {
        $this->asAdmin()->get('/admin')->assertStatus(200);
        $this->asAdmin()->get('/admin/producto')->assertStatus(200);
        $this->asAdmin()->get('/admin/stream')->assertStatus(200);
        $this->asAdmin()->get('/admin/categoria')->assertStatus(200);
        $this->asAdmin()->get('/admin/graficas')->assertStatus(200);
    }

    public function test_post_admin_sin_sesion_tambien_redirige_a_logout()
    {
        $this->post('/admin/categoria', ['nombre' => 'X'])->assertRedirect('/logout');
        $this->put('/admin/placements/home_sidebar', ['name' => 'X'])->assertRedirect('/logout');
    }
}
