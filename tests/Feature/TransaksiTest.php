<?php

namespace Tests\Feature;

use App\Models\PaketLayanan;
use App\Models\Pelanggan;
use App\Models\TransaksiLaundry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransaksiTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_can_create_transaksi_with_two_pakets(): void
    {
        $kasir = User::factory()->kasir()->create();
        $pelanggan = Pelanggan::factory()->create();
        $paket1 = PaketLayanan::factory()->create(['jenis_satuan' => 'kg', 'tarif' => 10000, 'estimasi_waktu' => 24]);
        $paket2 = PaketLayanan::factory()->create(['jenis_satuan' => 'kg', 'tarif' => 15000, 'estimasi_waktu' => 48]);

        $response = $this->actingAs($kasir)->post('/transaksi', [
            'pelanggan_id' => $pelanggan->id,
            'catatan'      => 'Pisahkan baju putih',
            'details'      => [
                [
                    'paket_id'     => $paket1->id,
                    'jumlah_berat' => 2.5,
                ],
                [
                    'paket_id'     => $paket2->id,
                    'jumlah_berat' => 1.0,
                ],
            ],
        ]);

        $transaksi = TransaksiLaundry::first();
        $this->assertNotNull($transaksi);
        $response->assertRedirect("/transaksi/{$transaksi->id}");

        $this->assertMatchesRegularExpression('/^LDR-\d{8}-\d{4}$/', $transaksi->no_resi);
        $this->assertEquals('antre', $transaksi->status_proses);

        $expectedTotal = (10000 * 2.5) + (15000 * 1.0);
        $this->assertEquals($expectedTotal, (float) $transaksi->total_biaya);
        $this->assertEquals($expectedTotal, (float) $transaksi->detailTransaksi()->sum('subtotal'));
    }

    public function test_create_transaksi_without_details_fails_with_422(): void
    {
        $kasir = User::factory()->kasir()->create();
        $pelanggan = Pelanggan::factory()->create();

        $response = $this->actingAs($kasir)->postJson('/transaksi', [
            'pelanggan_id' => $pelanggan->id,
            'details'      => [],
        ]);

        $response->assertStatus(422);
    }

    public function test_create_transaksi_with_zero_jumlah_berat_fails_with_422(): void
    {
        $kasir = User::factory()->kasir()->create();
        $pelanggan = Pelanggan::factory()->create();
        $paket = PaketLayanan::factory()->create();

        $response = $this->actingAs($kasir)->postJson('/transaksi', [
            'pelanggan_id' => $pelanggan->id,
            'details'      => [
                [
                    'paket_id'     => $paket->id,
                    'jumlah_berat' => 0,
                ],
            ],
        ]);

        $response->assertStatus(422);
    }

    public function test_create_transaksi_with_duplicate_paket_fails_with_422(): void
    {
        $kasir = User::factory()->kasir()->create();
        $pelanggan = Pelanggan::factory()->create();
        $paket = PaketLayanan::factory()->create(['jenis_satuan' => 'kg', 'tarif' => 10000]);

        $response = $this->actingAs($kasir)->postJson('/transaksi', [
            'pelanggan_id' => $pelanggan->id,
            'details'      => [
                ['paket_id' => $paket->id, 'jumlah_berat' => 1],
                ['paket_id' => $paket->id, 'jumlah_berat' => 2],
            ],
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('details.1.paket_id');
        $this->assertEquals(0, TransaksiLaundry::count());
    }
}
