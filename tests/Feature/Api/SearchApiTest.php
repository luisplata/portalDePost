<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class SearchApiTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_search_devuelve_productos_y_streams_que_matchean()
    {
        $this->makeProductoLegacy(['nombre' => 'Producto Alpha', 'tags' => 'alpha']);
        $this->makeStreamLegacy(['nombre' => 'Stream Alpha', 'tags' => 'alpha']);

        $response = $this->getJson('/api/search?query=alpha');

        $response->assertStatus(200)
            ->assertJsonPath('productos.current_page', 1)
            ->assertJsonPath('streams.current_page', 1);

        $productos = $response->json('productos.data');
        $streams = $response->json('streams.data');

        $this->assertCount(1, $productos);
        $this->assertSame('Producto Alpha', $productos[0]['nombre']);
        $this->assertCount(1, $streams);
        $this->assertSame('Stream Alpha', $streams[0]['nombre']);
    }

    public function test_search_excluye_inactivos_y_futuros()
    {
        $this->makeProductoLegacy(['nombre' => 'Alpha Activo', 'tags' => 'alpha']);
        $this->makeProductoLegacy(['nombre' => 'Alpha Inactivo', 'tags' => 'alpha', 'estado' => 0]);
        $this->makeProductoLegacy(['nombre' => 'Alpha Futuro', 'tags' => 'alpha', 'publication_date' => now()->addDay()]);
        $this->makeStreamLegacy(['nombre' => 'Alpha Stream Activo', 'tags' => 'alpha']);
        $this->makeStreamLegacy(['nombre' => 'Alpha Stream Inactivo', 'tags' => 'alpha', 'estado' => 0]);

        $response = $this->getJson('/api/search?query=alpha');

        $productos = collect($response->json('productos.data'))->pluck('nombre')->all();
        $streams = collect($response->json('streams.data'))->pluck('nombre')->all();

        $this->assertSame(['Alpha Activo'], $productos);
        $this->assertSame(['Alpha Stream Activo'], $streams);
    }

    public function test_search_respeta_paginas_y_per_page()
    {
        $this->makeProductoLegacy(['nombre' => 'Alpha 1', 'tags' => 'alpha']);
        $this->makeProductoLegacy(['nombre' => 'Alpha 2', 'tags' => 'alpha']);
        $this->makeStreamLegacy(['nombre' => 'Alpha Stream 1', 'tags' => 'alpha']);

        $response = $this->getJson('/api/search?query=alpha&per_page=1&productos_page=2&streams_page=1');

        $response->assertStatus(200);
        $this->assertSame(2, $response->json('productos.current_page'));
        $this->assertEquals(1, $response->json('productos.per_page'));
        $this->assertCount(1, $response->json('productos.data'));
        $this->assertSame(1, $response->json('streams.current_page'));
    }

    public function test_search_sin_parametros_responde_200()
    {
        $this->getJson('/api/search')->assertStatus(200)
            ->assertJsonStructure(['productos', 'streams']);
    }

    public function test_tag_search_filtra_por_tag()
    {
        $this->makeProductoLegacy(['nombre' => 'Producto Gamma', 'tags' => 'gamma-extra']);
        $this->makeProductoLegacy(['nombre' => 'Producto Otro', 'tags' => 'otro']);
        $this->makeStreamLegacy(['nombre' => 'Stream Gamma', 'tags' => 'gamma']);

        $response = $this->getJson('/api/tag/search?tag=gamma&productos_page=1&streams_page=1');

        $response->assertStatus(200);

        $productos = collect($response->json('productos.data'))->pluck('nombre')->all();
        $streams = collect($response->json('streams.data'))->pluck('nombre')->all();

        $this->assertSame(['Producto Gamma'], $productos);
        $this->assertSame(['Stream Gamma'], $streams);
    }

    public function test_tag_search_excluye_inactivos_y_respeta_per_page()
    {
        $this->makeProductoLegacy(['nombre' => 'Gamma Activo', 'tags' => 'gamma']);
        $this->makeProductoLegacy(['nombre' => 'Gamma Inactivo', 'tags' => 'gamma', 'estado' => 0]);
        $this->makeProductoLegacy(['nombre' => 'Gamma Futuro', 'tags' => 'gamma', 'publication_date' => now()->addDay()]);

        $response = $this->getJson('/api/tag/search?tag=gamma&per_page=5');

        $productos = collect($response->json('productos.data'))->pluck('nombre')->all();

        $this->assertSame(['Gamma Activo'], $productos);
        $this->assertEquals(5, $response->json('productos.per_page'));
    }
}
