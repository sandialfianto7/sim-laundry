<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_pelanggan_cannot_access_staff_dashboard(): void
    {
        $pelanggan = User::factory()->pelanggan()->create();

        $response = $this->actingAs($pelanggan)->get('/dashboard');

        $this->assertTrue(in_array($response->getStatusCode(), [302, 403]));
    }

    public function test_kasir_cannot_access_laporan(): void
    {
        $kasir = User::factory()->kasir()->create();

        $response = $this->actingAs($kasir)->get('/laporan');

        $response->assertStatus(403);
    }

    public function test_admin_can_access_laporan(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/laporan');

        $response->assertStatus(200);
    }

    public function test_admin_can_access_users(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/users');

        $response->assertStatus(200);
    }
}
