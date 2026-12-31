<?php

namespace Tests\Feature\Legacy;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class ContentRedirectTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_content_con_guiones_resuelve_el_producto()
    {
        $this->makeProductoLegacy(['nombre' => 'Producto Con Espacios']);

        $response = $this->get('/content/Producto-Con-Espacios');

        $response->assertStatus(200);
        $response->assertSee('Producto Con Espacios');
    }

    public function test_content_inexistente_responde_404()
    {
        $this->get('/content/No-Existe')->assertStatus(404);
    }

    public function test_content_de_producto_retirado_sigue_sirviendo_el_producto()
    {
        // DEUDA-02: /content/{slug} no filtra por estado; caracterizacion del
        // comportamiento actual. Actualizar cuando se decida corregirlo.
        $this->makeProductoLegacy([
            'nombre' => 'Producto Retirado',
            'estado' => 0,
        ]);

        $response = $this->get('/content/Producto-Retirado');

        $response->assertStatus(200);
        $response->assertSee('Producto Retirado');
    }

    public function test_redirect_por_id_inexistente_responde_404()
    {
        $this->get('/redirect/999999')->assertStatus(404);
    }

    public function test_redirection_por_nombre_inexistente_responde_404()
    {
        $this->get('/redirection/NoExiste')->assertStatus(404);
    }
}
