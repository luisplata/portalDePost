<?php

namespace Tests\Feature\Legacy;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class PPVWebTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_ficha_ppv_renderiza_stream_y_registra_log()
    {
        $id = $this->makeStreamLegacy([
            'nombre' => 'Stream Uno',
            'tags' => 'alpha-beta',
            'url' => 'https://cdn.example/embed',
        ]);

        $response = $this->get('/PPV/Stream-Uno');

        $response->assertStatus(200);
        $response->assertSee('Stream Uno');
        $response->assertSee('https://cdn.example/embed');
        $this->assertSame(1, DB::table('log_visit_streams')->where('stream_id', $id)->count());
    }

    public function test_ficha_ppv_inexistente_responde_404()
    {
        $this->get('/PPV/No-Existe')->assertStatus(404);
    }

    public function test_listado_ppv_web_queda_pendiente_por_deuda_03()
    {
        $this->markTestSkipped(
            'DEUDA-03: GET /PPV devuelve 500 por pasar un paginator a la vista; activar cuando se corrija.'
        );
    }
}
