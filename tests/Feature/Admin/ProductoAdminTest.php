<?php

namespace Tests\Feature\Admin;

use App\Producto;
use App\VisitPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class ProductoAdminTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_create_renderiza_formulario_con_categorias()
    {
        $this->makeCategoriaLegacy(['nombre' => 'Categoria Formulario']);

        $response = $this->asAdmin()->get('/admin/producto/create');

        $response->assertStatus(200);
        $response->assertSee('Categoria Formulario');
    }

    public function test_show_renderiza_el_producto()
    {
        $id = $this->makeProductoLegacy(['nombre' => 'Producto Visible']);

        $response = $this->asAdmin()->get('/admin/producto/'.$id);

        $response->assertStatus(200);
        $response->assertSee('Producto Visible');
    }

    public function test_edit_renderiza_el_producto_y_categorias()
    {
        $categoriaId = $this->makeCategoriaLegacy(['nombre' => 'Categoria Edit']);
        $id = $this->makeProductoLegacy([
            'nombre' => 'Producto Editable',
            'categorias_id' => $categoriaId,
        ]);

        $response = $this->asAdmin()->get('/admin/producto/'.$id.'/edit');

        $response->assertStatus(200);
        $response->assertSee('Producto Editable');
        $response->assertSee('Categoria Edit');
    }

    public function test_destroy_elimina_producto_y_sus_contadores()
    {
        $id = $this->makeProductoLegacy();
        $this->makeVisitPostLegacy($id, 3, 1);
        DB::table('log_visits')->insert([
            'producto_id' => $id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->asAdmin()->delete('/admin/producto/'.$id);

        $response->assertRedirect(url('admin/producto?mensaje=Se guardo el producto&tipo=success'));
        $this->assertNull(Producto::find($id));
        $this->assertSame(0, VisitPost::where('producto_id', $id)->count());
        $this->assertSame(0, DB::table('log_visits')->where('producto_id', $id)->count());
    }

    public function test_upload_view_renderiza_formulario()
    {
        $this->asAdmin()->get('/admin/producto/upload')->assertStatus(200);
    }
}
