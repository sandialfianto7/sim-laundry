<?php

namespace Tests\Feature;

use Tests\TestCase;

class DisplayModeTest extends TestCase
{
    public function test_public_page_uses_display_mode_toggle_instead_of_motion_saving(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('data-mode-toggle', false);
        $response->assertSee('dataset.simMode', false);
        $response->assertDontSee('data-' . 'motion-toggle', false);
        $response->assertDontSee('Hemat' . ' animasi');
    }
}
