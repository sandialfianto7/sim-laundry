<?php

namespace Tests\Feature;

use App\Models\PaketLayanan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\RiwayatStatusTransaksi;
use App\Models\TransaksiLaundry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesananCustomTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'laundry.tarif_cuci_per_kg' => 7000,
            'laundry.tarif_setrika_per_kg' => 4000,
            'laundry.tarif_ongkir_per_km' => 2000,
            'laundry.latitude_laundry' => -6.2088,
            'laundry.longitude_laundry' => 106.8456,
            'laundry.jarak_min_km' => 1,
            'laundry.jarak_maks_km' => 100,
            'laundry.estimasi_jam_custom' => 48,
        ]);
    }

    private function customer(): array
    {
        $user = User::factory()->pelanggan()->create();
        $pelanggan = Pelanggan::factory()->create([
            'user_id' => $user->id,
            'latitude' => -6.2088,
            'longitude' => 106.8456,
        ]);

        return [$user, $pelanggan];
    }

    public function test_customer_can_open_custom_order_form(): void
    {
        [$user] = $this->customer();

        $this->actingAs($user)->get('/akun/pesanan/create')
            ->assertOk()
            ->assertSee('Buat Pesanan Custom')
            ->assertSee('Antar-Jemput Kurir');
    }

    public function test_preview_calculates_cuci_setrika_and_courier_distance(): void
    {
        [$user] = $this->customer();

        $this->actingAs($user)->postJson('/akun/pesanan/preview', [
            'berat_per_item' => 2,
            'jumlah_item' => 1,
            'tambahan_setrika' => true,
            'metode_pengiriman' => 'kurir',
        ])->assertOk()
            ->assertJson([
                'berat_total' => 2,
                'jarak_km' => 1,
                'biaya_cuci' => 14000,
                'biaya_setrika' => 8000,
                'biaya_ongkir' => 2000,
                'total_biaya' => 24000,
            ]);
    }

    public function test_customer_order_is_saved_and_immediately_visible_in_orders(): void
    {
        [$user, $pelanggan] = $this->customer();
        $paket = PaketLayanan::factory()->create([
            'nama_paket' => 'Cuci Regular',
            'jenis_satuan' => 'kg',
            'is_aktif' => true,
        ]);

        $response = $this->actingAs($user)->post('/akun/pesanan', [
            'berat_per_item' => 2,
            'jumlah_item' => 2,
            'tambahan_setrika' => true,
            'metode_pengiriman' => 'kurir',
            'catatan' => 'Pisahkan pakaian putih.',
        ]);

        $transaksi = TransaksiLaundry::firstOrFail();
        $response->assertRedirect("/akun/transaksi/{$transaksi->id}");

        $this->assertSame('pelanggan', $transaksi->sumber_pesanan);
        $this->assertSame('kurir', $transaksi->metode_pengiriman);
        $this->assertEquals(4, (float) $transaksi->berat_total);
        $this->assertEquals(28000.0, (float) $transaksi->biaya_cuci);
        $this->assertEquals(16000.0, (float) $transaksi->biaya_setrika);
        $this->assertEquals(2000.0, (float) $transaksi->biaya_ongkir);
        $this->assertEquals(46000.0, (float) $transaksi->total_biaya);
        $this->assertDatabaseHas('detail_transaksi', [
            'transaksi_id' => $transaksi->id,
            'paket_id' => $paket->id,
            'subtotal' => 28000,
        ]);
        $this->assertDatabaseHas('riwayat_status_transaksi', [
            'transaksi_id' => $transaksi->id,
            'status_dari' => null,
            'status_ke' => 'antre',
        ]);

        $this->get('/akun/dashboard')->assertSee($transaksi->no_resi);
        $this->get("/akun/transaksi/{$transaksi->id}")
            ->assertSee('Detail Pesanan Custom')
            ->assertSee('Riwayat Perubahan Status')
            ->assertSee('Diantar');
    }

    public function test_courier_order_goes_through_diantar_before_selesai(): void
    {
        $kasir = User::factory()->kasir()->create();
        [$user, $pelanggan] = $this->customer();
        $transaksi = TransaksiLaundry::factory()->create([
            'pelanggan_id' => $pelanggan->id,
            'sumber_pesanan' => 'pelanggan',
            'metode_pengiriman' => 'kurir',
            'status_proses' => 'siap_diambil',
            'total_biaya' => 10000,
        ]);
        Pembayaran::factory()->create([
            'transaksi_id' => $transaksi->id,
            'jumlah' => 10000,
            'status_verifikasi' => 'terverifikasi',
            'tanggal_verifikasi' => now(),
            'diverifikasi_oleh' => $kasir->id,
        ]);

        $this->actingAs($kasir)->post("/transaksi/{$transaksi->id}/status", [
            'status_proses' => 'diantar',
        ])->assertRedirect();

        $this->assertSame('diantar', $transaksi->fresh()->status_proses);
        $this->assertDatabaseHas('riwayat_status_transaksi', [
            'transaksi_id' => $transaksi->id,
            'status_dari' => 'siap_diambil',
            'status_ke' => 'diantar',
        ]);

        $this->actingAs($user)->get("/akun/transaksi/{$transaksi->id}")
            ->assertSee('Diantar')
            ->assertSee('Riwayat Perubahan Status');
    }

    public function test_self_delivery_order_skips_diantar(): void
    {
        $kasir = User::factory()->kasir()->create();
        $transaksi = TransaksiLaundry::factory()->create([
            'metode_pengiriman' => 'antar_sendiri',
            'status_proses' => 'siap_diambil',
            'total_biaya' => 10000,
        ]);
        Pembayaran::factory()->create([
            'transaksi_id' => $transaksi->id,
            'jumlah' => 10000,
            'status_verifikasi' => 'terverifikasi',
            'tanggal_verifikasi' => now(),
            'diverifikasi_oleh' => $kasir->id,
        ]);

        $this->actingAs($kasir)->post("/transaksi/{$transaksi->id}/status", [
            'status_proses' => 'selesai',
        ])->assertRedirect();

        $this->assertSame('selesai', $transaksi->fresh()->status_proses);
        $this->assertDatabaseMissing('riwayat_status_transaksi', [
            'transaksi_id' => $transaksi->id,
            'status_ke' => 'diantar',
        ]);
    }
}
