<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\TransaksiLaundry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_laporan_and_filter_by_date_range(): void
    {
        $admin = User::factory()->admin()->create();

        // In-range transactions
        $t1 = TransaksiLaundry::factory()->create([
            'tanggal_terima'   => '2026-11-10 10:00:00',
            'estimasi_selesai' => '2026-11-11 10:00:00',
            'total_biaya'      => 20000,
        ]);
        $t2 = TransaksiLaundry::factory()->create([
            'tanggal_terima'   => '2026-11-15 12:00:00',
            'estimasi_selesai' => '2026-11-16 12:00:00',
            'total_biaya'      => 35000,
        ]);

        // Out-of-range transaction
        $t3 = TransaksiLaundry::factory()->create([
            'tanggal_terima'   => '2026-10-05 09:00:00',
            'estimasi_selesai' => '2026-10-06 09:00:00',
            'total_biaya'      => 50000,
        ]);

        // Verified payment in range
        Pembayaran::factory()->create([
            'transaksi_id'       => $t1->id,
            'jumlah'             => 20000,
            'status_verifikasi'  => 'terverifikasi',
            'tanggal_bayar'      => '2026-11-10 11:00:00',
            'tanggal_verifikasi' => '2026-11-10 11:00:00',
            'diverifikasi_oleh'  => $admin->id,
        ]);

        // Pending payment in range (should NOT count in penerimaanAktual)
        Pembayaran::factory()->create([
            'transaksi_id'      => $t2->id,
            'jumlah'            => 35000,
            'status_verifikasi' => 'menunggu',
            'tanggal_bayar'     => '2026-11-15 13:00:00',
        ]);

        // Verified payment out of range (should NOT count)
        Pembayaran::factory()->create([
            'transaksi_id'       => $t3->id,
            'jumlah'             => 50000,
            'status_verifikasi'  => 'terverifikasi',
            'tanggal_bayar'      => '2026-10-05 10:00:00',
            'tanggal_verifikasi' => '2026-10-05 10:00:00',
            'diverifikasi_oleh'  => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get('/laporan?tanggal_awal=2026-11-01&tanggal_akhir=2026-11-30');

        $response->assertStatus(200);
        $response->assertViewHas('jumlahTransaksi', 2);
        $response->assertViewHas('penerimaanAktual', 20000);
    }

    public function test_kasir_cannot_access_laporan(): void
    {
        $kasir = User::factory()->kasir()->create();

        $response = $this->actingAs($kasir)->get('/laporan');

        $response->assertStatus(403);
    }
}
