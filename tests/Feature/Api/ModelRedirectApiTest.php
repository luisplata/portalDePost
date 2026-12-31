<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class ModelRedirectApiTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_redirect_por_id_devuelve_hotlink_y_registra_click()
    {
        $id = $this->makeProductoLegacy([
            'hotLink' => 'https://affiliate.example/por-id',
        ]);

        $response = $this->getJson('/api/model/redirect/id/'.$id);

        $response->assertStatus(200)
            ->assertExactJson(['redirect_to' => 'https://affiliate.example/por-id']);

        $this->assertSame(1, (int) DB::table('visit_posts')->where('producto_id', $id)->value('idoAlPack'));
    }

    public function test_redirect_por_id_inexistente_responde_404()
    {
        $this->getJson('/api/model/redirect/id/999999')->assertStatus(404);
    }

    public function test_redirect_por_nombre_devuelve_hotlink_y_registra_click()
    {
        $id = $this->makeProductoLegacy([
            'nombre' => 'Producto Redirect Api',
            'hotLink' => 'https://affiliate.example/por-nombre',
        ]);

        $response = $this->getJson('/api/model/redirect/name/'.rawurlencode('Producto Redirect Api'));

        $response->assertStatus(200)
            ->assertExactJson(['redirect_to' => 'https://affiliate.example/por-nombre']);

        $this->assertSame(1, (int) DB::table('visit_posts')->where('producto_id', $id)->value('idoAlPack'));
    }

    public function test_redirect_por_nombre_inexistente_responde_404()
    {
        $this->getJson('/api/model/redirect/name/No-Existe')->assertStatus(404);
    }
}
