<?php

namespace Tests\Feature;

use App\Models\Keluhan;
use App\Models\Pelanggan;
use App\Models\TransaksiLaundry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeluhanTest extends TestCase
{
    use RefreshDatabase;

    public function test_pelanggan_can_submit_keluhan_for_own_transaksi(): void
    {
        $user = User::factory()->pelanggan()->create();
        $pelanggan = Pelanggan::factory()->create(['user_id' => $user->id]);
        $transaksi = TransaksiLaundry::factory()->create(['pelanggan_id' => $pelanggan->id]);

        $response = $this->actingAs($user)->post("/akun/transaksi/{$transaksi->id}/keluhan", [
            'isi_keluhan' => 'Ada noda yang belum hilang pada kemeja putih.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('keluhan', [
            'transaksi_id' => $transaksi->id,
            'isi_keluhan'  => 'Ada noda yang belum hilang pada kemeja putih.',
            'status'       => 'diajukan',
        ]);
    }

    public function test_pelanggan_cannot_submit_keluhan_for_others_transaksi(): void
    {
        $userA = User::factory()->pelanggan()->create();
        Pelanggan::factory()->create(['user_id' => $userA->id]);

        $userB = User::factory()->pelanggan()->create();
        $pelangganB = Pelanggan::factory()->create(['user_id' => $userB->id]);
        $transaksiB = TransaksiLaundry::factory()->create(['pelanggan_id' => $pelangganB->id]);

        $response = $this->actingAs($userA)->post("/akun/transaksi/{$transaksiB->id}/keluhan", [
            'isi_keluhan' => 'Keluhan ilegal',
        ]);

        $response->assertStatus(403);
    }

    public function test_kasir_cannot_update_keluhan_to_selesai_without_tindak_lanjut(): void
    {
        $kasir = User::factory()->kasir()->create();
        $keluhan = Keluhan::factory()->create(['status' => 'diajukan']);

        $response = $this->actingAs($kasir)->patchJson("/keluhan/{$keluhan->id}", [
            'status'        => 'selesai',
            'tindak_lanjut' => '',
        ]);

        $response->assertStatus(422);
        $this->assertEquals('diajukan', $keluhan->fresh()->status);
    }

    public function test_kasir_can_update_keluhan_to_selesai_with_tindak_lanjut(): void
    {
        $kasir = User::factory()->kasir()->create();
        $keluhan = Keluhan::factory()->create(['status' => 'diajukan']);

        $response = $this->actingAs($kasir)->patch("/keluhan/{$keluhan->id}", [
            'status'        => 'selesai',
            'tindak_lanjut' => 'Sudah dicuci ulang dan disetrika rapi.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('keluhan', [
            'id'             => $keluhan->id,
            'status'         => 'selesai',
            'tindak_lanjut'  => 'Sudah dicuci ulang dan disetrika rapi.',
            'ditangani_oleh' => $kasir->id,
        ]);
    }
}

