<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\TransaksiLaundry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PelangganOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_pelanggan_a_cannot_view_transaksi_of_pelanggan_b(): void
    {
        $userA = User::factory()->pelanggan()->create();
        Pelanggan::factory()->create(['user_id' => $userA->id]);

        $userB = User::factory()->pelanggan()->create();
        $pelangganB = Pelanggan::factory()->create(['user_id' => $userB->id]);
        $transaksiB = TransaksiLaundry::factory()->create(['pelanggan_id' => $pelangganB->id]);

        $response = $this->actingAs($userA)->get("/akun/transaksi/{$transaksiB->id}");

        $response->assertStatus(403);
    }

    public function test_pelanggan_a_can_view_own_transaksi(): void
    {
        $userA = User::factory()->pelanggan()->create();
        $pelangganA = Pelanggan::factory()->create(['user_id' => $userA->id]);
        $transaksiA = TransaksiLaundry::factory()->create(['pelanggan_id' => $pelangganA->id]);

        $response = $this->actingAs($userA)->get("/akun/transaksi/{$transaksiA->id}");

        $response->assertStatus(200);
    }
}

