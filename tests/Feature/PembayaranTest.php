<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\TransaksiLaundry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PembayaranTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_records_tunai_payment_auto_verified_and_updates_status_bayar(): void
    {
        $kasir = User::factory()->kasir()->create();
        $transaksi = TransaksiLaundry::factory()->create([
            'total_biaya'  => 50000,
            'status_bayar' => 'belum_lunas',
        ]);

        $response = $this->actingAs($kasir)->post("/transaksi/{$transaksi->id}/pembayaran", [
            'metode' => 'tunai',
            'jumlah' => 50000,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('pembayaran', [
            'transaksi_id'      => $transaksi->id,
            'metode'            => 'tunai',
            'jumlah'            => 50000,
            'status_verifikasi' => 'terverifikasi',
            'diverifikasi_oleh' => $kasir->id,
        ]);
        $this->assertEquals('lunas', $transaksi->fresh()->status_bayar);
    }

    public function test_pelanggan_uploads_transfer_proof_and_kasir_approves_full_amount(): void
    {
        Storage::fake('local');

        $pelangganUser = User::factory()->pelanggan()->create();
        $pelanggan = Pelanggan::factory()->create(['user_id' => $pelangganUser->id]);
        $transaksi = TransaksiLaundry::factory()->create([
            'pelanggan_id' => $pelanggan->id,
            'total_biaya'  => 30000,
            'status_bayar' => 'belum_lunas',
        ]);

        $file = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');

        $uploadResponse = $this->actingAs($pelangganUser)->post("/akun/transaksi/{$transaksi->id}/pembayaran", [
            'metode'         => 'transfer',
            'jumlah'         => 30000,
            'bukti_transfer' => $file,
        ]);

        $uploadResponse->assertRedirect();
        $pembayaran = Pembayaran::where('transaksi_id', $transaksi->id)->firstOrFail();
        $this->assertEquals('menunggu', $pembayaran->status_verifikasi);
        $this->assertEquals('belum_lunas', $transaksi->fresh()->status_bayar);
        Storage::disk('local')->assertExists($pembayaran->bukti_transfer);

        $kasir = User::factory()->kasir()->create();
        $approveResponse = $this->actingAs($kasir)->post("/pembayaran/{$pembayaran->id}/approve");

        $approveResponse->assertRedirect();
        $this->assertEquals('terverifikasi', $pembayaran->fresh()->status_verifikasi);
        $this->assertEquals('lunas', $transaksi->fresh()->status_bayar);
    }

    public function test_kasir_can_reject_transfer_payment_with_alasan(): void
    {
        $kasir = User::factory()->kasir()->create();
        $transaksi = TransaksiLaundry::factory()->create(['total_biaya' => 30000]);
        $pembayaran = Pembayaran::factory()->create([
            'transaksi_id'      => $transaksi->id,
            'metode'            => 'transfer',
            'jumlah'            => 30000,
            'bukti_transfer'    => 'bukti_transfer/fake.jpg',
            'status_verifikasi' => 'menunggu',
        ]);

        $response = $this->actingAs($kasir)->post("/pembayaran/{$pembayaran->id}/reject", [
            'catatan_kasir' => 'Nominal transfer tidak sesuai',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('pembayaran', [
            'id'                => $pembayaran->id,
            'status_verifikasi' => 'ditolak',
            'catatan_kasir'     => 'Nominal transfer tidak sesuai',
            'diverifikasi_oleh' => $kasir->id,
        ]);
        $this->assertEquals('belum_lunas', $transaksi->fresh()->status_bayar);
    }

    public function test_partial_payment_leaves_status_belum_lunas(): void
    {
        $kasir = User::factory()->kasir()->create();
        $transaksi = TransaksiLaundry::factory()->create([
            'total_biaya'  => 50000,
            'status_bayar' => 'belum_lunas',
        ]);

        $response = $this->actingAs($kasir)->post("/transaksi/{$transaksi->id}/pembayaran", [
            'metode' => 'tunai',
            'jumlah' => 20000,
        ]);

        $response->assertRedirect();
        $this->assertEquals('belum_lunas', $transaksi->fresh()->status_bayar);
        $this->assertEquals(30000.0, $transaksi->fresh()->sisaTagihan());
    }

    public function test_payment_over_sisa_tagihan_is_rejected_with_422(): void
    {
        $kasir = User::factory()->kasir()->create();
        $transaksi = TransaksiLaundry::factory()->create([
            'total_biaya'  => 25000,
            'status_bayar' => 'belum_lunas',
        ]);

        $response = $this->actingAs($kasir)->postJson("/transaksi/{$transaksi->id}/pembayaran", [
            'metode' => 'tunai',
            'jumlah' => 30000,
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_stacked_pending_transfers_cannot_exceed_tagihan(): void
    {
        Storage::fake('local');

        $pelangganUser = User::factory()->pelanggan()->create();
        $pelanggan = Pelanggan::factory()->create(['user_id' => $pelangganUser->id]);
        $transaksi = TransaksiLaundry::factory()->create([
            'pelanggan_id' => $pelanggan->id,
            'total_biaya'  => 30000,
            'status_bayar' => 'belum_lunas',
        ]);

        $this->actingAs($pelangganUser)->post("/akun/transaksi/{$transaksi->id}/pembayaran", [
            'metode'         => 'transfer',
            'jumlah'         => 20000,
            'bukti_transfer' => UploadedFile::fake()->create('bukti1.pdf', 100, 'application/pdf'),
        ])->assertSessionDoesntHaveErrors();

        $this->actingAs($pelangganUser)->post("/akun/transaksi/{$transaksi->id}/pembayaran", [
            'metode'         => 'transfer',
            'jumlah'         => 20000,
            'bukti_transfer' => UploadedFile::fake()->create('bukti2.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('jumlah');

        $this->assertDatabaseCount('pembayaran', 1);
        $this->assertEquals(10000.0, $transaksi->fresh()->sisaTersedia());
    }

    public function test_detail_hides_upload_form_when_pending_transfer_covers_the_balance(): void
    {
        Storage::fake('local');

        $pelangganUser = User::factory()->pelanggan()->create();
        $pelanggan = Pelanggan::factory()->create(['user_id' => $pelangganUser->id]);
        $transaksi = TransaksiLaundry::factory()->create([
            'pelanggan_id'  => $pelanggan->id,
            'total_biaya'   => 30000,
            'status_bayar'  => 'belum_lunas',
            'status_proses' => 'antre',
        ]);
        $pembayaran = Pembayaran::create([
            'transaksi_id'      => $transaksi->id,
            'jumlah'            => 30000,
            'metode'            => 'transfer',
            'status_verifikasi' => 'menunggu',
            'bukti_transfer'    => 'bukti_transfer/simulasi.png',
            'tanggal_bayar'     => now(),
        ]);

        $this->actingAs($pelangganUser)
            ->get("/akun/transaksi/{$transaksi->id}")
            ->assertOk()
            ->assertDontSee('Unggah Bukti Transfer')
            ->assertSee('Pembayaran Menunggu Verifikasi')
            ->assertSee(route('pembayaran.bukti', $pembayaran), false);
    }
}

