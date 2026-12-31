<?php

namespace Tests\Feature\Legacy;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class WebSearchTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_busqueda_web_renderiza_resultados_por_tag_y_nombre()
    {
        $this->makeProductoLegacy(['nombre' => 'Producto Alpha', 'tags' => 'alpha']);
        $this->makeStreamLegacy(['nombre' => 'Stream Alpha', 'tags' => 'alpha']);

        $response = $this->get('/search/alpha');

        $response->assertStatus(200);
        $response->assertSee('Producto Alpha');
        $response->assertSee('Stream Alpha');
    }

    public function test_busqueda_web_sin_resultados_responde_200()
    {
        $this->makeProductoLegacy(['nombre' => 'Otro', 'tags' => 'otro']);

        $response = $this->get('/search/zzz-no-existe');

        $response->assertStatus(200);
        $response->assertDontSee('Producto Alpha');
    }
}
