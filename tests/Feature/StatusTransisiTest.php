<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\TransaksiLaundry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusTransisiTest extends TestCase
{
    use RefreshDatabase;

    public function test_antre_to_cuci_transition_works(): void
    {
        $kasir = User::factory()->kasir()->create();
        $transaksi = TransaksiLaundry::factory()->create(['status_proses' => 'antre']);

        $response = $this->actingAs($kasir)->post("/transaksi/{$transaksi->id}/status", [
            'status_proses' => 'cuci',
        ]);

        $response->assertRedirect();
        $this->assertEquals('cuci', $transaksi->fresh()->status_proses);
    }

    public function test_antre_to_setrika_transition_fails_with_422(): void
    {
        $kasir = User::factory()->kasir()->create();
        $transaksi = TransaksiLaundry::factory()->create(['status_proses' => 'antre']);

        $response = $this->actingAs($kasir)->postJson("/transaksi/{$transaksi->id}/status", [
            'status_proses' => 'setrika',
        ]);

        $response->assertStatus(422);
        $this->assertEquals('antre', $transaksi->fresh()->status_proses);
    }

    public function test_selesai_to_antre_transition_fails_with_422(): void
    {
        $kasir = User::factory()->kasir()->create();
        $transaksi = TransaksiLaundry::factory()->create(['status_proses' => 'selesai']);

        $response = $this->actingAs($kasir)->postJson("/transaksi/{$transaksi->id}/status", [
            'status_proses' => 'antre',
        ]);

        $response->assertStatus(422);
        $this->assertEquals('selesai', $transaksi->fresh()->status_proses);
    }

    public function test_selesai_requires_paid_transaction(): void
    {
        $kasir = User::factory()->kasir()->create();
        $transaksi = TransaksiLaundry::factory()->create([
            'status_proses' => 'siap_diambil',
            'total_biaya'   => 10000,
        ]);

        $this->actingAs($kasir)->postJson("/transaksi/{$transaksi->id}/status", [
            'status_proses' => 'selesai',
        ])->assertStatus(422);

        $this->assertEquals('siap_diambil', $transaksi->fresh()->status_proses);

        Pembayaran::factory()->create([
            'transaksi_id'      => $transaksi->id,
            'jumlah'            => 10000,
            'status_verifikasi' => 'terverifikasi',
            'tanggal_verifikasi' => now(),
            'diverifikasi_oleh' => $kasir->id,
        ]);

        $this->actingAs($kasir)->postJson("/transaksi/{$transaksi->id}/status", [
            'status_proses' => 'selesai',
        ])->assertOk();

        $this->assertEquals('selesai', $transaksi->fresh()->status_proses);
    }
}
