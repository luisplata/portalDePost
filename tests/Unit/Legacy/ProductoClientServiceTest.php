<?php

namespace Tests\Unit\Legacy;

use App\Services\ProductoClientService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class ProductoClientServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    private function service(): ProductoClientService
    {
        return app(ProductoClientService::class);
    }

    public function test_show_producto_por_nombre_resuelve_guiones_y_registra_visita()
    {
        $id = $this->makeProductoLegacy(['nombre' => 'Producto Uno', 'tags' => 'alpha-beta']);

        $data = $this->service()->showProductoPorNombre('Producto-Uno');

        $this->assertSame($id, (int) $data['post']->id);
        $this->assertSame(['alpha', 'beta'], $data['tags']);
        $this->assertArrayHasKey('hot', $data);
        $this->assertArrayHasKey('popular', $data);
        $this->assertArrayHasKey('packs', $data);
        $this->assertArrayHasKey('other', $data);
        $this->assertSame(1, (int) DB::table('visit_posts')->where('producto_id', $id)->value('visita'));
        $this->assertSame(1, DB::table('log_visits')->where('producto_id', $id)->count());
    }

    public function test_show_producto_por_nombre_inexistente_lanza_model_not_found()
    {
        $this->expectException(ModelNotFoundException::class);

        $this->service()->showProductoPorNombre('No-Existe');
    }

    public function test_show_only_producto_por_nombre_numerico_devuelve_producto_y_suma_visita()
    {
        $id = $this->makeProductoLegacy(['nombre' => 'Producto Api']);

        $producto = $this->service()->showOnlyProductoPorNombre((string) $id);

        $this->assertSame($id, (int) $producto->id);
        $this->assertSame(1, (int) DB::table('visit_posts')->where('producto_id', $id)->value('visita'));
        $this->assertSame(1, DB::table('log_visits')->where('producto_id', $id)->count());
    }

    public function test_show_only_producto_inexistente_aborta_404()
    {
        $this->expectException(NotFoundHttpException::class);

        $this->service()->showOnlyProductoPorNombre('999999');
    }

    public function test_redirigir_por_id_suma_click_y_devuelve_hotlink()
    {
        $id = $this->makeProductoLegacy([
            'hotLink' => 'https://affiliate.example/destino',
        ]);

        $url = $this->service()->redirigirPorId($id);

        $this->assertSame('https://affiliate.example/destino', $url);
        $this->assertSame(1, (int) DB::table('visit_posts')->where('producto_id', $id)->value('idoAlPack'));
    }

    public function test_redirigir_por_id_inexistente_lanza_model_not_found()
    {
        $this->expectException(ModelNotFoundException::class);

        $this->service()->redirigirPorId(999999);
    }

    public function test_redirigir_por_nombre_suma_click_y_devuelve_hotlink()
    {
        $id = $this->makeProductoLegacy([
            'nombre' => 'Producto Redirect',
            'hotLink' => 'https://affiliate.example/por-nombre',
        ]);

        $url = $this->service()->redirigirPorNombre('Producto Redirect');

        $this->assertSame('https://affiliate.example/por-nombre', $url);
        $this->assertSame(1, (int) DB::table('visit_posts')->where('producto_id', $id)->value('idoAlPack'));
    }

    public function test_redirigir_por_nombre_inexistente_lanza_model_not_found()
    {
        $this->expectException(ModelNotFoundException::class);

        $this->service()->redirigirPorNombre('No Existe');
    }

    public function test_get_tags_devuelve_tags_unicos_de_productos_y_streams()
    {
        $this->makeProductoLegacy(['tags' => 'alpha-beta']);
        $this->makeStreamLegacy(['tags' => 'beta-gamma']);

        $tags = $this->service()->getTags();

        $this->assertContains('alpha', $tags);
        $this->assertContains('beta', $tags);
        $this->assertContains('gamma', $tags);
        $this->assertSame(array_values(array_unique($tags)), array_values($tags));
    }
}
