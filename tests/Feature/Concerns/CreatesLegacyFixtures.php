<?php

namespace Tests\Feature\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Fixtures compartidos por los tests de auth/admin/web legacy.
 *
 * El archivo no termina en Test.php para que PHPUnit no lo ejecute como suite.
 */
trait CreatesLegacyFixtures
{
    /**
     * Sesion de admin que acepta el middleware `logeado`.
     *
     * @return $this
     */
    protected function asAdmin()
    {
        return $this->withSession(['admin' => (object) ['nombre' => 'tester']]);
    }

    protected function makeUsuario(array $attributes = []): int
    {
        return DB::table('usuarios')->insertGetId(array_merge([
            'nombre' => 'Admin '.uniqid(),
            'email' => 'admin-'.uniqid().'@example.test',
            'telefono' => '555-0100',
            'pass' => sha1('secret'),
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    protected function makeCategoriaLegacy(array $attributes = []): int
    {
        $id = DB::table('categorias')->insertGetId(array_merge([
            'nombre' => 'Categoria '.uniqid(),
            'descripcion' => 'Categoria de prueba',
            'padre' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));

        // Las vistas heredadas acceden a $categoria->categoria->nombre; con
        // padre=0 la relacion belongsTo devuelve null. Autoreferenciarla deja
        // el fixture renderizable sin cambiar datos de negocio.
        if (!isset($attributes['padre'])) {
            DB::table('categorias')->where('id', $id)->update(['padre' => $id]);
        }

        return $id;
    }

    protected function makeProductoLegacy(array $attributes = []): int
    {
        return DB::table('productos')->insertGetId(array_merge([
            'nombre' => 'Producto '.uniqid(),
            'imagen' => 'https://cdn.example/product.jpg',
            'categorias_id' => $this->makeCategoriaLegacy(),
            'estado' => 1,
            'NombreLink' => 'PCK 1',
            'hotLink' => 'https://example.com/hot',
            'publication_date' => now()->subDay(),
            'isVideo' => '0',
            'url_video' => '',
            'tags' => 'alpha',
            'published' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    protected function makeStreamLegacy(array $attributes = []): int
    {
        return DB::table('streams')->insertGetId(array_merge([
            'nombre' => 'Stream '.uniqid(),
            'imagen' => 'https://cdn.example/stream.jpg',
            'estado' => 1,
            'url' => 'https://cdn.example/live',
            'publication_date' => now()->subDay(),
            'tags' => 'alpha',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    protected function makeVisitPostLegacy(int $productoId, int $visita = 0, int $idoAlPack = 0): int
    {
        return DB::table('visit_posts')->insertGetId([
            'producto_id' => $productoId,
            'visita' => $visita,
            'idoAlPack' => $idoAlPack,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function makeVisitStreamLegacy(int $streamId, int $visita = 0): int
    {
        return DB::table('visit_streams')->insertGetId([
            'stream_id' => $streamId,
            'visita' => $visita,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
