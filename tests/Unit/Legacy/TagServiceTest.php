<?php

namespace Tests\Unit\Legacy;

use App\Services\TagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class TagServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_get_all_tags_devuelve_tags_unicos_de_productos_y_streams()
    {
        $this->makeProductoLegacy(['tags' => 'alpha-beta']);
        $this->makeProductoLegacy(['tags' => 'beta-gamma']);
        $this->makeStreamLegacy(['tags' => 'gamma-delta']);

        $tags = array_values((new TagService())->getAllTags());

        sort($tags);

        $this->assertSame(['alpha', 'beta', 'delta', 'gamma'], $tags);
    }

    public function test_get_all_tags_sin_registros_devuelve_array_vacio()
    {
        $this->assertSame([], (new TagService())->getAllTags());
    }
}
