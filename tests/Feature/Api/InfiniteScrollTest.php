<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class InfiniteScrollTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_infinite_scroll_devuelve_html_con_productos_publicados()
    {
        $this->makeProductoLegacy(['nombre' => 'Producto Scroll']);
        $this->makeProductoLegacy(['nombre' => 'Producto Scroll Inactivo', 'estado' => 0]);

        $response = $this->get('/api/infiniteScroll');

        $response->assertStatus(200);
        $response->assertSee('Producto Scroll');
        $response->assertDontSee('Producto Scroll Inactivo');
        $response->assertSee('/content/', false);
    }

    public function test_infinite_scroll_stream_devuelve_html_con_streams_publicados()
    {
        $this->makeStreamLegacy(['nombre' => 'Stream Scroll']);
        $this->makeStreamLegacy(['nombre' => 'Stream Scroll Futuro', 'publication_date' => now()->addDay()]);

        $response = $this->get('/api/infiniteScrollStream');

        $response->assertStatus(200);
        $response->assertSee('Stream Scroll');
        $response->assertDontSee('Stream Scroll Futuro');
        $response->assertSee('/PPV/', false);
    }

    public function test_infinite_scroll_sin_datos_responde_200()
    {
        $this->get('/api/infiniteScroll')->assertStatus(200);
        $this->get('/api/infiniteScrollStream')->assertStatus(200);
    }
}
