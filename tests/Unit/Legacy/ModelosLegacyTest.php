<?php

namespace Tests\Unit\Legacy;

use App\Categoria;
use App\LogVisitStream;
use App\Producto;
use App\Stream;
use App\VisitPost;
use App\VisitStream;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class ModelosLegacyTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_producto_relaciones_visitas_logs_y_categoria()
    {
        $categoriaId = $this->makeCategoriaLegacy(['nombre' => 'Categoria Relacion']);
        $id = $this->makeProductoLegacy([
            'nombre' => 'Producto Con Espacios',
            'categorias_id' => $categoriaId,
            'tags' => 'alpha-beta',
        ]);
        $this->makeVisitPostLegacy($id, 2, 1);
        DB::table('log_visits')->insert([
            'producto_id' => $id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $producto = Producto::find($id);

        $this->assertSame('Producto-Con-Espacios', $producto->ConvertNameNormalToUrl());
        $this->assertSame('Categoria Relacion', $producto->categoria->nombre);
        $this->assertSame(2, (int) $producto->Visitas->visita);
        $this->assertCount(1, $producto->LogVisitas);
    }

    public function test_visit_post_add_visita_y_add_hotlink_incrementan()
    {
        $id = $this->makeProductoLegacy();
        $visitId = $this->makeVisitPostLegacy($id, 0, 0);
        $visit = VisitPost::find($visitId);

        $visit->AddVisita();
        $visit->AddHotLink();

        $visit = VisitPost::find($visitId);
        $this->assertSame(1, (int) $visit->visita);
        $this->assertSame(1, (int) $visit->idoAlPack);
    }

    public function test_stream_relaciones_visita_log_y_categoria_se_crean()
    {
        $id = $this->makeStreamLegacy([
            'nombre' => 'Stream Con Espacios',
            'tags' => 'alpha-beta',
        ]);
        $stream = Stream::find($id);

        $this->assertSame('Stream-Con-Espacios', $stream->ConvertNameNormalToUrl());
        $this->assertNull($stream->Visitas);

        $stream->CreateVisit();
        $stream->CreateLog();

        $stream = Stream::find($id);
        $this->assertInstanceOf(VisitStream::class, $stream->Visitas);
        $this->assertSame(1, (int) $stream->Visitas->visita);
        $this->assertSame(1, LogVisitStream::where('stream_id', $id)->count());
    }

    public function test_visit_stream_add_visita_incrementa()
    {
        $streamId = $this->makeStreamLegacy();
        $visitId = $this->makeVisitStreamLegacy($streamId, 0);
        $visit = VisitStream::find($visitId);

        $visit->AddVisita();

        $this->assertSame(1, (int) VisitStream::find($visitId)->visita);
    }

    public function test_categoria_relacion_padre()
    {
        $padreId = $this->makeCategoriaLegacy(['nombre' => 'Padre']);
        $hijoId = $this->makeCategoriaLegacy(['nombre' => 'Hijo', 'padre' => $padreId]);

        $hijo = Categoria::find($hijoId);

        $this->assertSame('Padre', $hijo->categoria->nombre);
    }
}
