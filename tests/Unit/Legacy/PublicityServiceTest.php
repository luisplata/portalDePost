<?php

namespace Tests\Unit\Legacy;

use App\Services\PublicityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class PublicityServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    private function makeConfig(string $key, string $url): int
    {
        return DB::table('config_publicities')->insertGetId([
            'key' => $key,
            'value' => json_encode(['url' => $url, 'image' => 'https://cdn.example/img.jpg']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_handle_redirect_inexistente_devuelve_null()
    {
        $this->assertNull((new PublicityService())->handleRedirect('no-existe', 'user-1'));
    }

    public function test_handle_redirect_crea_publicity_si_no_existe()
    {
        $configId = $this->makeConfig('promo', 'https://example.com/promo');

        $url = (new PublicityService())->handleRedirect('promo', 'user-1');

        $this->assertSame('https://example.com/promo', $url);
        $fila = DB::table('publicities')
            ->where('config_publicities_id', $configId)
            ->where('uuid_user', 'user-1')
            ->first();
        $this->assertNotNull($fila);
        $this->assertSame(0, (int) $fila->count);
    }

    public function test_handle_redirect_incrementa_count_en_visitas_siguientes()
    {
        $configId = $this->makeConfig('promo', 'https://example.com/promo');
        $service = new PublicityService();

        $service->handleRedirect('promo', 'user-2');
        $service->handleRedirect('promo', 'user-2');

        $fila = DB::table('publicities')
            ->where('config_publicities_id', $configId)
            ->where('uuid_user', 'user-2')
            ->first();
        $this->assertSame(1, (int) $fila->count);
        $this->assertSame(1, DB::table('publicities')->where('config_publicities_id', $configId)->count());
    }

    public function test_handle_redirect_sin_uuid_usa_anonimo()
    {
        $configId = $this->makeConfig('promo', 'https://example.com/promo');

        (new PublicityService())->handleRedirect('promo', null);

        $this->assertSame(
            1,
            DB::table('publicities')
                ->where('config_publicities_id', $configId)
                ->where('uuid_user', 'anonymous')
                ->count()
        );
    }
}
