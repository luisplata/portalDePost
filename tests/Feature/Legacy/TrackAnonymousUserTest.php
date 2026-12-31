<?php

namespace Tests\Feature\Legacy;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesLegacyFixtures;
use Tests\TestCase;

class TrackAnonymousUserTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyFixtures;

    public function test_sin_cookie_genera_uuid_cookie_y_registra_actividad()
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertCookie('anonymous_user_id');

        $anonimo = DB::table('anonymous_users')->first();
        $this->assertNotNull($anonimo);
        $this->assertNotEmpty($anonimo->uuid_user);

        $actividad = DB::table('activities_anonymous_users')
            ->where('user_uuid', $anonimo->uuid_user)
            ->first();
        $this->assertNotNull($actividad);
        $this->assertNotNull(json_decode($actividad->data, true));
    }

    public function test_con_cookie_existente_reutiliza_el_uuid_y_no_duplica_usuario()
    {
        $uuid = '550e8400-e29b-41d4-a716-446655440000';

        $this->withCookie('anonymous_user_id', $uuid)->get('/')->assertStatus(200);
        $this->withCookie('anonymous_user_id', $uuid)->get('/login')->assertStatus(200);

        $this->assertSame(1, DB::table('anonymous_users')->where('uuid_user', $uuid)->count());
        $this->assertSame(2, DB::table('activities_anonymous_users')->where('user_uuid', $uuid)->count());
    }

    public function test_user_agent_bot_usa_el_agent_como_identidad_sin_cookie()
    {
        $agent = 'Mi_Bot/1.0';

        $response = $this->withHeader('User-Agent', $agent)->get('/');

        $response->assertStatus(200);
        $response->assertCookieMissing('anonymous_user_id');

        $this->assertDatabaseHas('anonymous_users', ['uuid_user' => $agent]);
        $this->assertDatabaseHas('activities_anonymous_users', ['user_uuid' => $agent]);
    }
}
