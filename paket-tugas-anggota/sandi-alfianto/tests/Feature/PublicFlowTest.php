<?php

namespace Tests\Feature;

use App\Models\DetailTransaksi;
use App\Models\PaketLayanan;
use App\Models\Pelanggan;
use App\Models\TransaksiLaundry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_receives_up_to_four_active_packages(): void
    {
        PaketLayanan::factory()->count(5)->create(['is_aktif' => true]);
        $inactive = PaketLayanan::factory()->create(['is_aktif' => false]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewIs('welcome');
        $response->assertViewHas('packages', function ($packages) use ($inactive) {
            return $packages->count() === 4
                && $packages->every(fn (PaketLayanan $package) => $package->is_aktif)
                && ! $packages->contains($inactive);
        });
        $response->assertViewHas('stats');
    }

    public function test_public_tracking_finds_transaction_by_resi(): void
    {
        $transaksi = TransaksiLaundry::factory()->create([
            'no_resi'       => 'LDR-20261125-0042',
            'status_proses' => 'cuci',
        ]);
        DetailTransaksi::factory()->create([
            'transaksi_id' => $transaksi->id,
            'nama_paket'   => 'Cuci Express',
            'jenis_satuan' => 'kg',
            'jumlah_berat' => 2.5,
        ]);

        $last4 = substr($transaksi->pelanggan->no_telepon, -4);
        $response = $this->get('/lacak?resi=LDR-20261125-0042&telepon=' . $last4);

        $response->assertOk();
        $response->assertViewIs('public.track');
        $response->assertSee('LDR-20261125-0042');
        $response->assertSee('Cuci Express');
        $response->assertSee('Lacak tanpa login');
    }

    public function test_tracking_page_section_links_navigate_back_to_landing_page(): void
    {
        $home = route('home');

        $this->get('/lacak')
            ->assertOk()
            ->assertSee('href="' . $home . '#layanan"', false)
            ->assertSee('href="' . $home . '#cara-kerja"', false)
            ->assertSee('href="' . $home . '#keunggulan"', false);

        $this->get('/')
            ->assertOk()
            ->assertSee('href="#layanan"', false)
            ->assertSee('href="#cara-kerja"', false)
            ->assertSee('href="#keunggulan"', false);
    }

    public function test_public_tracking_unknown_resi_shows_error_without_opening_auth_modal(): void
    {
        $response = $this->get('/lacak?resi=LDR-20000101-9999&telepon=0000');

        $response->assertOk();
        $response->assertSee('Nomor resi atau 4 digit terakhir telepon tidak cocok');
        $response->assertViewHas('transaksi', null);
        $response->assertDontSee('data-auth-open');
    }

    public function test_public_tracking_validation_error_does_not_open_auth_modal(): void
    {
        $response = $this->get('/lacak?resi=' . str_repeat('x', 31));

        $response->assertSessionHasErrors('resi');
        $response->assertDontSee('data-auth-open');
    }

    public function test_address_update_requires_map_coordinates(): void
    {
        $user = User::factory()->pelanggan()->create();
        Pelanggan::factory()->create(['user_id' => $user->id, 'alamat' => null]);

        $this->actingAs($user)
            ->post('/akun/alamat', [
                'alamat'     => 'Jl. Melati No. 12, Jakarta',
                'no_telepon' => '081234567890',
            ])
            ->assertSessionHasErrors(['latitude', 'longitude']);
    }
}
