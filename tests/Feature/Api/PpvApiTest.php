<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class PpvApiTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_ppv_listado_pagina_solo_streams_activos_y_publicados()
    {
        $this->makeStreamLegacy(['nombre' => 'Stream Visible']);
        $this->makeStreamLegacy(['nombre' => 'Stream Inactivo', 'estado' => 0]);
        $this->makeStreamLegacy(['nombre' => 'Stream Futuro', 'publication_date' => now()->addDay()]);

        $response = $this->getJson('/api/ppv?page=1');

        $response->assertStatus(200)
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 12);

        $nombres = collect($response->json('data'))->pluck('nombre')->all();

        $this->assertSame(['Stream Visible'], $nombres);
    }

    public function test_ppv_detalle_devuelve_stream_e_incrementa_visita()
    {
        $id = $this->makeStreamLegacy(['nombre' => 'Stream Detalle']);

        $response = $this->getJson('/api/ppv/'.$id);

        $response->assertStatus(200)
            ->assertJsonPath('id', $id)
            ->assertJsonPath('nombre', 'Stream Detalle');

        $this->assertSame(1, (int) DB::table('visit_streams')->where('stream_id', $id)->value('visita'));
    }

    public function test_ppv_detalle_inexistente_responde_404()
    {
        $this->getJson('/api/ppv/999999')->assertStatus(404);
    }

    public function test_registrar_visita_legacy_incrementa_visita()
    {
        $id = $this->makeStreamLegacy();

        $this->get('/api/registrarVisita/'.$id)->assertStatus(200);

        $this->assertSame(1, (int) DB::table('visit_streams')->where('stream_id', $id)->value('visita'));
    }

    public function test_registrar_visita_legacy_inexistente_responde_404()
    {
        $this->get('/api/registrarVisita/999999')->assertStatus(404);
    }
}
