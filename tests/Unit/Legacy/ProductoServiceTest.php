<?php

namespace Tests\Unit\Legacy;

use App\Services\ProductoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class ProductoServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    private function service(): ProductoService
    {
        return app(ProductoService::class);
    }

    public function test_banners_devuelve_hasta_seis_activos_y_publicados()
    {
        for ($i = 0; $i < 8; $i++) {
            $this->makeProductoLegacy(['nombre' => 'Banner '.$i]);
        }
        $this->makeProductoLegacy(['nombre' => 'Banner Inactivo', 'estado' => 0]);
        $this->makeProductoLegacy(['nombre' => 'Banner Futuro', 'publication_date' => now()->addDay()]);

        $banners = $this->service()->getBanners();

        $this->assertCount(6, $banners);
        $this->assertNotContains('Banner Inactivo', $banners->pluck('nombre')->all());
        $this->assertNotContains('Banner Futuro', $banners->pluck('nombre')->all());
    }

    public function test_hot_y_popular_delegan_en_el_ranking()
    {
        $this->makeProductoLegacy(['nombre' => 'Ranking Uno']);
        $this->makeProductoLegacy(['nombre' => 'Ranking Dos']);

        $hot = $this->service()->getHot();
        $popular = $this->service()->getPopular();

        $this->assertNotEmpty($hot);
        $this->assertNotEmpty($popular);
        $this->assertTrue(isset($hot[0]->visita));
        $this->assertTrue(isset($popular[0]->idoAlPack));
    }

    public function test_packs_pagina_de_a_diez_solo_activos_y_publicados()
    {
        for ($i = 0; $i < 11; $i++) {
            $this->makeProductoLegacy(['nombre' => 'Pack '.$i]);
        }
        $this->makeProductoLegacy(['nombre' => 'Pack Inactivo', 'estado' => 0]);

        $packs = $this->service()->getPacks();

        $this->assertCount(10, $packs->items());
        $this->assertSame(11, $packs->total());
    }

    public function test_data_for_homepage_devuelve_las_cinco_claves()
    {
        $this->makeProductoLegacy(['tags' => 'alpha']);

        $data = $this->service()->getDataForHomepage();

        $this->assertSame(['banners', 'hot', 'popular', 'packs', 'other'], array_keys($data));
    }

    public function test_posts_by_tag_y_by_name_filtran_y_paginan()
    {
        $this->makeProductoLegacy(['nombre' => 'Especial Uno', 'tags' => 'especial']);
        $this->makeProductoLegacy(['nombre' => 'Especial Dos', 'tags' => 'especial']);
        $this->makeProductoLegacy(['nombre' => 'Comun', 'tags' => 'comun']);

        $porTag = $this->service()->getPostsByTag('especial');
        $porNombre = $this->service()->getPostsByName('Especial');

        $this->assertSame(2, $porTag->total());
        $this->assertSame(2, $porNombre->total());
        $this->assertSame(10, $porTag->perPage());
    }
}
