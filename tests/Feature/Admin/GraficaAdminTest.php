<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class GraficaAdminTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_index_renderiza_la_vista_de_graficas()
    {
        $this->makeProductoLegacy(['nombre' => 'Producto Grafica']);

        $response = $this->asAdmin()->get('/admin/graficas');

        $response->assertStatus(200);
        $response->assertSee('myChart');
    }

    public function test_acciones_stub_del_resource_responden_sin_error()
    {
        $this->asAdmin()->get('/admin/graficas/create')->assertStatus(200);
        $this->asAdmin()->post('/admin/graficas', [])->assertStatus(200);
        $this->asAdmin()->get('/admin/graficas/1')->assertStatus(200);
        $this->asAdmin()->get('/admin/graficas/1/edit')->assertStatus(200);
        $this->asAdmin()->put('/admin/graficas/1', [])->assertStatus(200);
        $this->asAdmin()->delete('/admin/graficas/1')->assertStatus(200);
    }
}
