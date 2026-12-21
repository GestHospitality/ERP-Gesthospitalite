<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_retourne_db_ok(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertExactJson(['db' => 'ok']);
    }

    public function test_route_inconnue_retourne_le_format_d_erreur_commun(): void
    {
        $this->getJson('/api/nexiste-pas')
            ->assertNotFound()
            ->assertJsonStructure(['code', 'message', 'details'])
            ->assertJson(['code' => 'NOT_FOUND']);
    }
}
