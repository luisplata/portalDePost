<?php

namespace Tests\Feature\Admin;

use App\Stream;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class StreamAdminTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_index_lista_streams()
    {
        $this->makeStreamLegacy(['nombre' => 'Stream Listado']);

        $response = $this->asAdmin()->get('/admin/stream');

        $response->assertStatus(200);
        $response->assertSee('Stream Listado');
    }

    public function test_create_renderiza_formulario()
    {
        $this->asAdmin()->get('/admin/stream/create')->assertStatus(200);
    }

    public function test_upload_view_renderiza_formulario()
    {
        $this->asAdmin()->get('/admin/stream/upload')->assertStatus(200);
    }

    public function test_store_crea_stream_activo_y_redirige()
    {
        $response = $this->asAdmin()->post('/admin/stream', [
            'nombre' => 'Stream Nuevo',
            'image' => 'https://cdn.example/nuevo.jpg',
            'publication_date' => '2026-01-01 10:00:00',
            'url' => 'https://cdn.example/live-nuevo',
            'tags' => 'beta-gamma',
        ]);

        $response->assertRedirect(url('admin/stream?1'));

        $stream = Stream::where('nombre', 'Stream Nuevo')->first();
        $this->assertNotNull($stream);
        $this->assertSame('https://cdn.example/nuevo.jpg', $stream->imagen);
        $this->assertSame('https://cdn.example/live-nuevo', $stream->url);
        $this->assertSame('beta-gamma', $stream->tags);
        $this->assertSame(1, (int) $stream->estado);
    }

    public function test_show_rende_view_legacy_con_bug_conocido()
    {
        $id = $this->makeStreamLegacy(['nombre' => 'Stream Visible']);

        // Bug legacy: la vista admin.stream.view accede a $stream->categoria,
        // relacion que Stream no define, y responde 500. Se caracteriza el
        // comportamiento actual; actualizar este test cuando se corrija.
        $response = $this->asAdmin()->get('/admin/stream/'.$id);

        $response->assertStatus(500);
    }

    public function test_edit_renderiza_el_stream()
    {
        $id = $this->makeStreamLegacy(['nombre' => 'Stream Editable']);

        $response = $this->asAdmin()->get('/admin/stream/'.$id.'/edit');

        $response->assertStatus(200);
        $response->assertSee('Stream Editable');
    }

    public function test_update_modifica_stream_y_redirige()
    {
        $id = $this->makeStreamLegacy(['nombre' => 'Original']);

        $response = $this->asAdmin()->put('/admin/stream/'.$id, [
            'nombre' => 'Actualizado',
            'imagen' => 'https://cdn.example/actualizado.jpg',
            'publication_date' => '2026-02-02 12:00:00',
            'url' => 'https://cdn.example/live-actualizado',
            'estado' => '0',
            'tags' => 'delta',
        ]);

        $response->assertRedirect(url('admin/stream?mensaje=Se modifico el stream con exito&tipo=success'));

        $stream = Stream::find($id);
        $this->assertSame('Actualizado', $stream->nombre);
        $this->assertSame('https://cdn.example/actualizado.jpg', $stream->imagen);
        $this->assertSame('https://cdn.example/live-actualizado', $stream->url);
        $this->assertSame('delta', $stream->tags);
        $this->assertSame(0, (int) $stream->estado);
    }

    public function test_destroy_elimina_stream_y_redirige()
    {
        $id = $this->makeStreamLegacy();

        $response = $this->asAdmin()->delete('/admin/stream/'.$id);

        $response->assertRedirect(url('admin/stream?mensaje=Se elimino el stream&tipo=success'));
        $this->assertNull(Stream::find($id));
    }

    public function test_upload_file_importa_streams_desde_csv()
    {
        $csv = "Stream CSV,https://cdn.example/csv.jpg,2026-01-02 10:00:00,https://cdn.example/live-csv,omega\n";
        $archivo = UploadedFile::fake()->createWithContent('streams.csv', $csv);

        $response = $this->asAdmin()->post('/admin/stream/uploadFile', ['logo' => $archivo]);

        $response->assertRedirect(url('admin/stream'));

        $stream = Stream::where('nombre', 'Stream CSV')->first();
        $this->assertNotNull($stream);
        $this->assertSame('https://cdn.example/csv.jpg', $stream->imagen);
        $this->assertSame('https://cdn.example/live-csv', $stream->url);
        $this->assertSame('omega', $stream->tags);
        $this->assertSame(1, (int) $stream->estado);
    }
}
