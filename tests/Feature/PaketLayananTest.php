<?php

namespace Tests\Feature;

use App\Models\PaketLayanan;
use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaketLayananTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_edit_and_toggle_paket_layanan(): void
    {
        $admin = User::factory()->admin()->create();

        $createResponse = $this->actingAs($admin)->post('/paket-layanan', [
            'nama_paket'     => 'Cuci Komplit Express',
            'jenis_satuan'   => 'kg',
            'tarif'          => 12000,
            'estimasi_waktu' => 12,
            'is_aktif'       => true,
        ]);

        $createResponse->assertRedirect('/paket-layanan');
        $this->assertDatabaseHas('paket_layanan', [
            'nama_paket' => 'Cuci Komplit Express',
            'tarif'      => 12000,
            'is_aktif'   => true,
        ]);

        $paket = PaketLayanan::where('nama_paket', 'Cuci Komplit Express')->firstOrFail();

        $editResponse = $this->actingAs($admin)->put("/paket-layanan/{$paket->id}", [
            'nama_paket'     => 'Cuci Komplit Super',
            'jenis_satuan'   => 'kg',
            'tarif'          => 15000,
            'estimasi_waktu' => 8,
            'is_aktif'       => true,
        ]);

        $editResponse->assertRedirect('/paket-layanan');
        $this->assertDatabaseHas('paket_layanan', [
            'id'         => $paket->id,
            'nama_paket' => 'Cuci Komplit Super',
            'tarif'      => 15000,
        ]);

        $toggleResponse = $this->actingAs($admin)->post("/paket-layanan/{$paket->id}/toggle");
        $toggleResponse->assertRedirect('/paket-layanan');
        $this->assertDatabaseHas('paket_layanan', [
            'id'       => $paket->id,
            'is_aktif' => false,
        ]);
    }

    public function test_inactive_paket_cannot_be_used_in_new_transaksi(): void
    {
        $kasir = User::factory()->kasir()->create();
        $pelanggan = Pelanggan::factory()->create();
        $inactivePaket = PaketLayanan::factory()->inactive()->create();

        $response = $this->actingAs($kasir)->postJson('/transaksi', [
            'pelanggan_id' => $pelanggan->id,
            'details'      => [
                [
                    'paket_id'     => $inactivePaket->id,
                    'jumlah_berat' => 2.5,
                ],
            ],
        ]);

        $response->assertStatus(422);
    }
}
