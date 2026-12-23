<?php

namespace Tests\Feature;

use Tests\TestCase;

class MapsScriptTest extends TestCase
{
    public function test_maps_script_is_loaded_when_api_key_is_configured(): void
    {
        config()->set('services.google_maps.api_key', 'test-maps-key');

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('simMapsProvider', false);
        $response->assertSee('test-maps-key', false);
        $response->assertSee('libraries=places', false);
    }

    public function test_maps_script_is_skipped_without_api_key(): void
    {
        config()->set('services.google_maps.api_key', null);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('maps.googleapis.com', false);
    }
}
