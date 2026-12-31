<?php

namespace Tests\Feature\Admin;

use App\Categoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class CategoriaAdminTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_index_lista_categorias()
    {
        $this->makeCategoriaLegacy(['nombre' => 'Categoria Listada']);

        $response = $this->asAdmin()->get('/admin/categoria');

        $response->assertStatus(200);
        $response->assertSee('Categoria Listada');
    }

    public function test_create_renderiza_formulario()
    {
        $this->asAdmin()->get('/admin/categoria/create')->assertStatus(200);
    }

    public function test_store_crea_categoria_y_redirige()
    {
        $response = $this->asAdmin()->post('/admin/categoria', [
            'nombre' => 'Nueva Categoria',
            'descripcion' => 'Descripcion nueva',
            'padre' => 0,
        ]);

        $response->assertRedirect(url('admin/categoria?mensaje=Se creo correctamente la categoria&tipo=seccess'));

        $categoria = Categoria::where('nombre', 'Nueva Categoria')->first();
        $this->assertNotNull($categoria);
        $this->assertSame('Descripcion nueva', $categoria->descripcion);
        $this->assertSame(0, (int) $categoria->padre);
    }

    public function test_show_renderiza_la_categoria()
    {
        $id = $this->makeCategoriaLegacy(['nombre' => 'Categoria Visible']);

        $response = $this->asAdmin()->get('/admin/categoria/'.$id);

        $response->assertStatus(200);
        $response->assertSee('Categoria Visible');
    }

    public function test_edit_renderiza_la_categoria()
    {
        $id = $this->makeCategoriaLegacy(['nombre' => 'Categoria Editable']);

        $response = $this->asAdmin()->get('/admin/categoria/'.$id.'/edit');

        $response->assertStatus(200);
        $response->assertSee('Categoria Editable');
    }

    public function test_update_modifica_categoria_y_redirige()
    {
        $id = $this->makeCategoriaLegacy(['nombre' => 'Original']);

        $response = $this->asAdmin()->put('/admin/categoria/'.$id, [
            'nombre' => 'Actualizada',
            'descripcion' => 'Otra descripcion',
            'padre' => 1,
        ]);

        $response->assertRedirect(url('categoria?mensaje=Se actualizo la categoria&tipo=success'));

        $categoria = Categoria::find($id);
        $this->assertSame('Actualizada', $categoria->nombre);
        $this->assertSame('Otra descripcion', $categoria->descripcion);
        $this->assertSame(1, (int) $categoria->padre);
    }

    public function test_destroy_elimina_categoria_y_redirige()
    {
        $id = $this->makeCategoriaLegacy();

        $response = $this->asAdmin()->delete('/admin/categoria/'.$id);

        $response->assertRedirect(url('categoria?mensaje=Se elimino con exito&tipo=success'));
        $this->assertNull(Categoria::find($id));
    }
}
