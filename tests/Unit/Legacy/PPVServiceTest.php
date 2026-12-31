<?php

namespace Tests\Unit\Legacy;

use App\Services\PPVService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class PPVServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    private function service(): PPVService
    {
        return app(PPVService::class);
    }

    public function test_get_stream_by_slug_resuelve_guiones_a_espacios()
    {
        $id = $this->makeStreamLegacy(['nombre' => 'Stream Uno']);

        $stream = $this->service()->getStreamBySlug('Stream-Uno');

        $this->assertSame($id, (int) $stream->id);
    }

    public function test_get_stream_by_slug_inexistente_lanza_model_not_found()
    {
        $this->expectException(ModelNotFoundException::class);

        $this->service()->getStreamBySlug('No-Existe');
    }

    public function test_get_stream_by_id_incrementa_visita_y_devuelve_stream()
    {
        $id = $this->makeStreamLegacy(['nombre' => 'Stream Visita']);

        $stream = $this->service()->getStreamById($id);

        $this->assertSame($id, (int) $stream->id);
        $this->assertSame(1, (int) DB::table('visit_streams')->where('stream_id', $id)->value('visita'));
    }

    public function test_get_stream_by_id_inexistente_lanza_model_not_found()
    {
        $this->expectException(ModelNotFoundException::class);

        $this->service()->getStreamById(999999);
    }

    public function test_get_stream_tags_devuelve_array_explosionado()
    {
        $stream = app(\App\Stream::class);
        $stream->tags = 'alpha-beta-gamma';

        $this->assertSame(['alpha', 'beta', 'gamma'], $this->service()->getStreamTags($stream));
    }

    public function test_get_first_streams_solo_devuelve_activos_y_publicados()
    {
        $visible = $this->makeStreamLegacy(['nombre' => 'Visible']);
        $this->makeStreamLegacy(['nombre' => 'Inactivo', 'estado' => 0]);
        $this->makeStreamLegacy(['nombre' => 'Futuro', 'publication_date' => now()->addDay()]);

        $resultado = $this->service()->getFirstStreams();

        $nombres = collect($resultado->items())->pluck('nombre')->all();
        $this->assertContains('Visible', $nombres);
        $this->assertNotContains('Inactivo', $nombres);
        $this->assertNotContains('Futuro', $nombres);
        $this->assertSame(12, $resultado->perPage());
    }

    public function test_buscar_devuelve_listas_por_tag_y_por_nombre()
    {
        $this->makeProductoLegacy(['nombre' => 'Producto Alpha', 'tags' => 'alpha']);
        $this->makeStreamLegacy(['nombre' => 'Stream Alpha', 'tags' => 'alpha']);

        $resultado = $this->service()->buscar('alpha');

        $this->assertSame(
            ['posts', 'postNames', 'streams', 'streamNames', 'other'],
            array_keys($resultado)
        );
        $this->assertNotEmpty($resultado['posts']);
        $this->assertNotEmpty($resultado['postNames']);
        $this->assertNotEmpty($resultado['streams']->items());
        $this->assertNotEmpty($resultado['other']);
    }

    public function test_buscar_sin_resultados_devuelve_colecciones_vacias()
    {
        $this->makeProductoLegacy(['nombre' => 'Otro', 'tags' => 'otro']);
        $this->makeStreamLegacy(['nombre' => 'Otro Stream', 'tags' => 'otro']);

        $resultado = $this->service()->buscar('zzz-no-existe');

        $this->assertEmpty($resultado['posts']);
        $this->assertEmpty($resultado['postNames']);
        $this->assertEmpty($resultado['streams']->items());
        $this->assertEmpty($resultado['streamNames']->items());
    }
}
