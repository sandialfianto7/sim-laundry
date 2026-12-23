<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PaketLayanan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\SerahTerimaCucian;
use App\Models\TransaksiLaundry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EnhancedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_distinct_dashboards_render_properly(): void
    {
        $admin = User::factory()->admin()->create();
        $kasir = User::factory()->kasir()->create();
        $pelangganUser = User::factory()->pelanggan()->create();
        Pelanggan::factory()->create(['user_id' => $pelangganUser->id]);

        $this->actingAs($admin)->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Panel Administrasi')
            ->assertSee('Metrik Utama');

        $this->actingAs($kasir)->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Panel Operasional')
            ->assertSee('Metrik Utama');

        $this->actingAs($pelangganUser)->get('/akun/dashboard')
            ->assertStatus(200)
            ->assertSee('Portal Pelanggan');
    }

    public function test_audit_log_records_status_change_and_restricts_access(): void
    {
        $admin = User::factory()->admin()->create();
        $kasir = User::factory()->kasir()->create();
        $transaksi = TransaksiLaundry::factory()->create(['status_proses' => 'antre']);

        $this->actingAs($kasir)->post("/transaksi/{$transaksi->id}/status", [
            'status_proses' => 'cuci',
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $kasir->id,
            'aksi' => 'status_cucian_diubah',
            'model_type' => 'TransaksiLaundry',
            'model_id' => $transaksi->id,
        ]);

        $this->actingAs($kasir)->get('/audit-log')->assertStatus(403);
        $this->actingAs($admin)->get('/audit-log')->assertStatus(200);
    }

    public function test_transaksi_search_and_pelanggan_isolation(): void
    {
        $kasir = User::factory()->kasir()->create();
        $userA = User::factory()->pelanggan()->create();
        $userB = User::factory()->pelanggan()->create();
        $pelA = Pelanggan::factory()->create(['user_id' => $userA->id, 'nama' => 'Andi Wijaya', 'no_telepon' => '0811111111']);
        $pelB = Pelanggan::factory()->create(['user_id' => $userB->id, 'nama' => 'Siti Rahma', 'no_telepon' => '0822222222']);

        $trxA = TransaksiLaundry::factory()->create(['pelanggan_id' => $pelA->id, 'no_resi' => 'LDR-20261125-0001']);
        $trxB = TransaksiLaundry::factory()->create(['pelanggan_id' => $pelB->id, 'no_resi' => 'LDR-20261125-0002']);

        $this->actingAs($kasir)->get('/transaksi?q=0811111111')
            ->assertStatus(200)
            ->assertSee('LDR-20261125-0001')
            ->assertDontSee('LDR-20261125-0002');

        $this->actingAs($userA)->get('/akun/transaksi?q=LDR-20261125-0002')
            ->assertStatus(200)
            ->assertSee('Riwayat Transaksi (0)');
    }

    public function test_laporan_csv_export_restricted_to_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)->get('/laporan/export')->assertStatus(403);

        $response = $this->actingAs($admin)->get('/laporan/export?tanggal_awal=' . now()->toDateString() . '&tanggal_akhir=' . now()->toDateString());
        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
    }

    public function test_pricing_rules_minimum_weight_rounding_and_preview(): void
    {
        config(['laundry.min_berat_kg' => 1.0, 'laundry.pembulatan_berat_mode' => 'ceil_half']);

        $kasir = User::factory()->kasir()->create();
        $pelanggan = Pelanggan::factory()->create();
        $paket = PaketLayanan::factory()->create(['jenis_satuan' => 'kg', 'tarif' => 10000, 'estimasi_waktu' => 24]);

        // 0.5 kg should be billed at min 1.0 kg = 10000, minus diskon 2000 + biaya_tambahan 1000 = 9000
        $preview = $this->actingAs($kasir)->postJson('/transaksi/preview', [
            'diskon' => 2000,
            'biaya_tambahan' => 1000,
            'details' => [
                ['paket_id' => $paket->id, 'jumlah_berat' => 0.5],
            ],
        ]);
        $preview->assertStatus(200)->assertJson([
            'subtotal_awal' => 10000,
            'total_biaya' => 9000,
        ]);

        $this->actingAs($kasir)->post('/transaksi', [
            'pelanggan_id' => $pelanggan->id,
            'diskon' => 2000,
            'biaya_tambahan' => 1000,
            'details' => [
                ['paket_id' => $paket->id, 'jumlah_berat' => 0.5],
            ],
        ])->assertRedirect();

        $trx = TransaksiLaundry::firstOrFail();
        $this->assertEquals(9000.0, (float) $trx->total_biaya);
        $this->assertEquals(0.5, (float) $trx->detailTransaksi()->first()->jumlah_asli);
        $this->assertEquals(1.0, (float) $trx->detailTransaksi()->first()->jumlah_berat);
    }

    public function test_serah_terima_recording_and_bukti_access_control(): void
    {
        Storage::fake('local');

        $kasir = User::factory()->kasir()->create();
        $userA = User::factory()->pelanggan()->create();
        $userB = User::factory()->pelanggan()->create();
        $pelA = Pelanggan::factory()->create(['user_id' => $userA->id]);
        $pelB = Pelanggan::factory()->create(['user_id' => $userB->id]);
        $trxA = TransaksiLaundry::factory()->create([
            'pelanggan_id' => $pelA->id,
            'status_proses' => 'siap_diambil',
            'total_biaya' => 10000,
        ]);
        Pembayaran::factory()->create([
            'transaksi_id' => $trxA->id,
            'jumlah' => 10000,
            'metode' => 'tunai',
            'status_verifikasi' => 'terverifikasi',
            'tanggal_verifikasi' => now(),
            'diverifikasi_oleh' => $kasir->id,
        ]);

        $file = UploadedFile::fake()->create('serah.jpg', 100, 'image/jpeg');

        $this->actingAs($kasir)->post("/transaksi/{$trxA->id}/serah-terima", [
            'jenis' => 'pengambilan',
            'nama_penerima' => 'Budi',
            'catatan' => 'Diterima lengkap',
            'bukti_foto' => $file,
        ])->assertRedirect();

        $record = SerahTerimaCucian::firstOrFail();
        Storage::disk('local')->assertExists($record->bukti_foto);
        $this->assertEquals('selesai', $trxA->fresh()->status_proses);

        $this->actingAs($userA)->get("/serah-terima/{$record->id}/bukti")->assertStatus(200);
        $this->actingAs($userB)->get("/serah-terima/{$record->id}/bukti")->assertStatus(403);
    }

    public function test_last_active_admin_protection_and_inactive_login_blocked(): void
    {
        $onlyAdmin = User::factory()->admin()->create(['is_aktif' => true]);

        $this->actingAs($onlyAdmin)
            ->postJson("/users/{$onlyAdmin->id}/toggle")
            ->assertStatus(422);

        $this->assertTrue($onlyAdmin->fresh()->is_aktif);

        // Second admin allows deactivating a kasir, and deactivated user cannot login
        $kasir = User::factory()->kasir()->create([
            'password' => Hash::make('SecretPass123!'),
            'is_aktif' => true,
        ]);

        $this->actingAs($onlyAdmin)->post("/users/{$kasir->id}/toggle")->assertRedirect();
        $this->assertFalse($kasir->fresh()->is_aktif);

        $this->post('/staff/login', [
            'email' => $kasir->email,
            'password' => 'SecretPass123!',
        ])->assertSessionHasErrors('email');
    }

    public function test_serah_terima_menolak_pengambilan_sebelum_siap_dan_lunas(): void
    {
        $kasir = User::factory()->kasir()->create();
        $transaksi = TransaksiLaundry::factory()->create([
            'status_proses' => 'antre',
            'total_biaya'   => 10000,
        ]);

        $this->actingAs($kasir)->post("/transaksi/{$transaksi->id}/serah-terima", [
            'jenis' => 'pengambilan',
        ])->assertSessionHasErrors('jenis');

        $this->assertEquals(0, SerahTerimaCucian::count());

        $transaksi->update(['status_proses' => 'siap_diambil']);

        $this->actingAs($kasir)->post("/transaksi/{$transaksi->id}/serah-terima", [
            'jenis' => 'pengambilan',
        ])->assertSessionHasErrors('jenis');

        $this->assertEquals(0, SerahTerimaCucian::count());
        $this->assertEquals('siap_diambil', $transaksi->fresh()->status_proses);
    }
}
